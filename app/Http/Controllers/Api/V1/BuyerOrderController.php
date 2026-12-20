<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BuyerOrderController extends Controller
{
    private function demo(): Order
    {
        return Order::where('number', Order::DEMO_NUMBER)->where('is_demo', true)->firstOrFail();
    }

    public function show(): OrderResource
    {
        return new OrderResource(DB::transaction(fn () => $this->demo()->load('items', 'stageChanges')));
    }

    public function invoice(): StreamedResponse
    {
        $order = $this->demo();
        abort_unless($order->invoiceAvailable(), 404);

        return Storage::disk('local')->download($order->invoice_path, "invoice-{$order->number}.pdf", [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
