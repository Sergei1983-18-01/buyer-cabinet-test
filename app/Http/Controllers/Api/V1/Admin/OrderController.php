<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\UpdateOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class OrderController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function show(string $number): OrderResource
    {
        return new OrderResource(DB::transaction(fn () => Order::with('items')->where('number', $number)->firstOrFail()));
    }

    private function forUpdate(string $number, int $version): Order
    {
        $order = Order::where('number', $number)->lockForUpdate()->firstOrFail();
        abort_if($order->version !== $version, 409, 'Заявка уже изменилась. Обновите страницу и повторите действие.');

        return $order;
    }

    public function update(UpdateOrderRequest $request, string $number): OrderResource
    {
        $data = $request->validated();

        return DB::transaction(function () use ($number, $data) {
            $order = $this->forUpdate($number, $data['version']);
            $previousStage = $order->stage;
            $order->replaceItems($data['items']);
            $order->stage = $data['stage'];
            $order->payment_status = $data['paymentStatus'];
            $order->version++;
            $order->save();
            if ($previousStage !== $order->stage) {
                $order->stageChanges()->create([
                    'from_stage' => $previousStage,
                    'to_stage' => $order->stage,
                    'changed_at' => now(),
                ]);
            }
            $this->audit->log('order.updated', $order, ['version' => $order->version]);

            return new OrderResource($order->load('items'));
        }, 3);
    }

    public function upload(Request $request, string $number): OrderResource
    {
        $request->validate([
            'version' => 'required|integer|min:1',
            'invoice' => 'required|file|max:10240|mimetypes:application/pdf|extensions:pdf',
        ]);
        $file = $request->file('invoice');
        $contents = $file->get();
        if (! str_starts_with($contents, '%PDF-') || ! str_ends_with(rtrim($contents), '%%EOF')) {
            throw ValidationException::withMessages(['invoice' => 'Выберите корректный PDF.']);
        }

        $disk = Storage::disk('local');
        $path = $file->store('invoices', 'local');
        abort_unless($path, 500, 'Не удалось записать файл.');

        try {
            [$order, $oldPath] = DB::transaction(function () use ($number, $request, $path, $disk, $contents) {
                $order = $this->forUpdate($number, $request->integer('version'));
                $oldPath = $order->invoice_path;
                if ($order->payment_status === 'unbilled' || ! $order->items()->where('status', 'matched')->exists()) {
                    throw ValidationException::withMessages(['invoice' => 'Сначала подберите товары и укажите статус оплаты.']);
                }
                if ($order->invoice_needs_update && $oldPath && $disk->get($oldPath) === $contents) {
                    throw ValidationException::withMessages(['invoice' => 'Этот счёт устарел. Загрузите обновлённый PDF.']);
                }
                $order->invoice_path = $path;
                $order->invoice_needs_update = false;
                $order->version++;
                $order->save();
                $this->audit->log('order.invoice_uploaded', $order, ['version' => $order->version]);

                return [$order->load('items'), $oldPath];
            }, 3);
        } catch (Throwable $error) {
            $disk->delete($path);
            throw $error;
        }

        if ($oldPath) {
            $disk->delete($oldPath);
        }

        return new OrderResource($order);
    }
}
