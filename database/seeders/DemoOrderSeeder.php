<?php

namespace Database\Seeders;

use App\Models\Order;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DemoOrderSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            if (Order::where('number', Order::DEMO_NUMBER)->exists()) {
                return;
            }

            $data = json_decode(file_get_contents(__DIR__.'/fixtures/order.json'), true, flags: JSON_THROW_ON_ERROR);
            $path = 'invoices/demo-'.Order::DEMO_NUMBER.'.pdf';
            if (! Storage::disk('local')->put($path, file_get_contents(__DIR__.'/fixtures/invoice-demo.pdf'))) {
                throw new RuntimeException('Не удалось сохранить учебный PDF.');
            }

            $order = Order::forceCreate([
                'number' => Order::DEMO_NUMBER,
                'is_demo' => true,
                'payer' => $data['payer'],
                'stage' => 'sourcing',
                'payment_status' => 'unpaid',
            ]);
            $order->replaceItems($data['items']);
            $order->invoice_path = $path;
            $order->save();
        });
    }
}
