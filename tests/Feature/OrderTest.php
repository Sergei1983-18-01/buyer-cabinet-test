<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\Services\AuditLogger;
use Database\Seeders\DemoOrderSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    private const BUYER = '/api/v1/buyer/order';

    private const ADMIN = '/api/v1/admin/orders/853933';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function staff(): void
    {
        Sanctum::actingAs(User::where('email', 'manager@example.com')->firstOrFail());
    }

    private function pdf(bool $original = false): UploadedFile
    {
        $path = $original ? 'database/seeders/fixtures/invoice-demo.pdf' : 'tests/browser/invoice-10.pdf';

        return UploadedFile::fake()->createWithContent('invoice.pdf', file_get_contents(base_path($path)));
    }

    private function draft(): array
    {
        return $this->getJson(self::BUYER)->assertOk()->json('data');
    }

    public function test_only_the_explicit_demo_and_its_private_pdf_are_public(): void
    {
        $order = Order::firstOrFail();
        $other = $order->replicate();
        $other->number = '123';
        $other->payer = ['name' => 'Скрытая организация'];
        $other->save();

        $this->getJson(self::BUYER.'?number=123&stage=fulfillment')
            ->assertOk()->assertJsonPath('data.number', '853933')
            ->assertJsonPath('data.stage', 'sourcing')
            ->assertJsonPath('data.processedCount', 9)
            ->assertJsonPath('data.totalKopecks', 13178600)
            ->assertJsonPath('data.items.9.lineTotalKopecks', null)
            ->assertDontSee('invoices/')->assertJsonMissing(['name' => 'Скрытая организация']);
        $this->get(self::BUYER.'/invoice')->assertDownload('invoice-853933.pdf');
        $this->getJson(self::BUYER.'/123')->assertNotFound();
        $this->getJson(self::BUYER.'/123/invoice')->assertNotFound();
        $this->get('/storage/'.$order->invoice_path)->assertNotFound();
        $this->get('/materials/invoice-demo.pdf')->assertNotFound();
        $order->is_demo = false;
        $order->save();
        $this->getJson(self::BUYER)->assertNotFound();
        $this->getJson(self::BUYER.'/invoice')->assertNotFound();
    }

    public function test_stage_history_records_only_actual_transitions_in_reverse_order(): void
    {
        $this->staff();
        $this->freezeSecond();
        $data = $this->draft();
        $this->assertSame([], $data['stageHistory']);
        $data['stage'] = 'proposal';
        $first = now()->toIso8601String();
        $next = $this->putJson(self::ADMIN, $data)->assertOk()->json('data');
        $this->assertDatabaseHas('order_stage_changes', [
            'order_id' => Order::firstOrFail()->id, 'from_stage' => 'sourcing', 'to_stage' => 'proposal',
            'changed_at' => now()->toDateTimeString(),
        ]);
        $data['stage'] = 'received';
        $this->putJson(self::ADMIN, $data)->assertConflict();
        $next['paymentStatus'] = 'paid';
        $next = $this->putJson(self::ADMIN, $next)->assertOk()->json('data');
        $next = $this->putJson(self::ADMIN, $next)->assertOk()->json('data');
        $this->assertDatabaseCount('order_stage_changes', 1);

        $this->travel(2)->minutes();
        $next['stage'] = 'sourcing';
        $this->putJson(self::ADMIN, $next)->assertOk();
        $this->getJson(self::BUYER)->assertOk()
            ->assertJsonPath('data.stage', 'sourcing')
            ->assertJsonPath('data.paymentStatus', 'paid')
            ->assertJsonPath('data.invoice.available', true)
            ->assertJsonPath('data.stageHistory', [
                ['from' => 'proposal', 'to' => 'sourcing', 'changedAt' => now()->toIso8601String()],
                ['from' => 'sourcing', 'to' => 'proposal', 'changedAt' => $first],
            ]);
    }

    public function test_stage_history_rolls_back_with_order_on_audit_failure(): void
    {
        $this->staff();
        $data = $this->draft();
        $data['stage'] = 'fulfillment';
        $this->mock(AuditLogger::class)->shouldReceive('log')->once()->andThrow(new \RuntimeException('Audit unavailable'));
        $this->putJson(self::ADMIN, $data)->assertServerError();
        $this->assertDatabaseCount('order_stage_changes', 0);
        $this->assertDatabaseHas('orders', ['number' => '853933', 'version' => $data['version'], 'stage' => 'sourcing']);
    }

    public function test_tenth_line_reprices_order_and_requires_new_pdf_for_current_version(): void
    {
        $data = $this->draft();
        $this->staff();
        $data['items'][9] = array_replace($data['items'][9], [
            'supplierName' => 'Тройник DN160/110 45°',
            'status' => 'matched',
            'unitPriceKopecks' => 125050,
            'lineTotalKopecks' => 1,
        ]);
        $data['stage'] = 'proposal';
        $data['totalKopecks'] = 1;
        $this->putJson(self::ADMIN, $data)->assertOk()
            ->assertJsonPath('data.items.9.lineTotalKopecks', 500200)
            ->assertJsonPath('data.totalKopecks', 13678800)
            ->assertJsonPath('data.invoice.needsUpdate', true);
        $this->seed(DemoOrderSeeder::class);
        $this->getJson(self::BUYER)->assertJsonPath('data.processedCount', 10)
            ->assertJsonPath('data.totalKopecks', 13678800)
            ->assertJsonPath('data.stage', 'proposal')->assertJsonPath('data.invoice.available', false);
        $this->get(self::BUYER.'/invoice')->assertNotFound();
        $this->putJson(self::ADMIN, $data)->assertConflict();
        $this->postJson(self::ADMIN.'/invoice', ['version' => 1, 'invoice' => $this->pdf()])->assertConflict();
        $this->postJson(self::ADMIN.'/invoice', ['version' => 2, 'invoice' => $this->pdf(true)])->assertUnprocessable();
        $this->postJson(self::ADMIN.'/invoice', ['version' => 2, 'invoice' => $this->pdf()])
            ->assertOk()->assertJsonPath('data.invoice.needsUpdate', false)->assertJsonPath('data.invoice.available', true);
        $pdf = $this->get(self::BUYER.'/invoice')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame(file_get_contents(base_path('tests/browser/invoice-10.pdf')), $pdf->streamedContent());
        $this->assertCount(1, Storage::disk('local')->allFiles('invoices'));
    }

    public function test_stage_and_payment_are_independent_but_same_price_replacement_invalidates_invoice(): void
    {
        $this->staff();
        $data = $this->draft();
        $data['stage'] = 'proposal';
        $data['paymentStatus'] = 'paid';
        $data = $this->putJson(self::ADMIN, $data)->assertOk()->assertJsonPath('data.invoice.available', true)
            ->assertJsonPath('data.paymentStatus', 'paid')->assertJsonPath('data.stage', 'proposal')->json('data');
        $data['items'][0]['supplierSku'] = 'REPLACEMENT';
        $data = $this->putJson(self::ADMIN, $data)->assertOk()->assertJsonPath('data.totalKopecks', 13178600)
            ->assertJsonPath('data.invoice.needsUpdate', true)->json('data');
        $data['paymentStatus'] = 'unpaid';
        $this->putJson(self::ADMIN, $data)->assertOk()->assertJsonPath('data.invoice.needsUpdate', true);
        $this->get(self::BUYER.'/invoice')->assertNotFound();
    }

    public function test_quantity_price_removal_and_pending_status_are_accounted_for(): void
    {
        $this->staff();
        $data = $this->draft();
        $data['items'][0]['quantity'] = 3;
        $data['items'][0]['unitPriceKopecks'] = 101;
        $data = $this->putJson(self::ADMIN, $data)->assertOk()->assertJsonPath('data.invoice.needsUpdate', true)
            ->assertJsonPath('data.items.0.lineTotalKopecks', 303)->json('data');
        array_pop($data['items']);
        $data['items'][0]['status'] = 'pending';
        $this->putJson(self::ADMIN, $data)->assertOk()->assertJsonPath('data.totalCount', 9)
            ->assertJsonPath('data.processedCount', 8)->assertJsonPath('data.items.0.unitPriceKopecks', null)
            ->assertJsonPath('data.items.0.supplierName', null)->assertJsonPath('data.totalKopecks', 11548200);
    }

    public function test_invalid_data_and_fake_pdf_do_not_change_order(): void
    {
        $this->staff();
        $data = $this->draft();
        $data['items'][0]['quantity'] = -1;
        $data['items'][1]['unitPriceKopecks'] = 25.5;
        $data['items'][9]['status'] = 'matched';
        $data['stage'] = 'unknown';
        $data['paymentStatus'] = 'unknown';
        $this->putJson(self::ADMIN, $data)->assertUnprocessable()->assertJsonValidationErrors([
            'stage', 'paymentStatus', 'items.0.quantity', 'items.1.unitPriceKopecks',
            'items.9.supplierName', 'items.9.unitPriceKopecks',
        ]);
        $this->postJson(self::ADMIN.'/invoice', [
            'version' => 1, 'invoice' => UploadedFile::fake()->createWithContent('invoice.pdf', 'not a PDF'),
        ])->assertUnprocessable();
        $this->assertSame(1, $this->draft()['version']);
    }

    public function test_guest_and_regular_user_cannot_write_or_upload(): void
    {
        $data = $this->draft();
        $data['paymentStatus'] = 'paid';
        $this->putJson(self::BUYER, $data)->assertMethodNotAllowed();
        $this->getJson(self::ADMIN)->assertUnauthorized();
        $this->putJson(self::ADMIN, $data)->assertUnauthorized();
        $this->postJson(self::ADMIN.'/invoice', ['version' => 1, 'invoice' => $this->pdf()])->assertUnauthorized();
        Sanctum::actingAs(User::where('email', 'user@example.com')->firstOrFail());
        $this->getJson(self::ADMIN)->assertForbidden();
        $this->putJson(self::ADMIN, $data)->assertForbidden();
        $this->postJson(self::ADMIN.'/invoice', ['version' => 1, 'invoice' => $this->pdf()])->assertForbidden();
        $this->assertSame(1, $this->draft()['version']);
    }

    public function test_admin_access_and_view_permission_are_insufficient_to_write(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->givePermissionTo('admin.access', 'orders.view');
        Sanctum::actingAs($user);
        $data = $this->getJson(self::ADMIN)->assertOk()->json('data');
        $this->putJson(self::ADMIN, $data)->assertForbidden();
        $this->postJson(self::ADMIN.'/invoice', ['version' => 1, 'invoice' => $this->pdf()])->assertForbidden();
        $user->givePermissionTo('orders.update');
        $this->postJson(self::ADMIN.'/invoice', ['version' => 1, 'invoice' => $this->pdf()])->assertForbidden();
        $user->update(['is_active' => false]);
        $this->putJson(self::ADMIN, $data)->assertForbidden();
        $this->assertSame(1, $this->draft()['version']);
    }
}
