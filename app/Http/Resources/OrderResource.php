<?php

namespace App\Http\Resources;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStageChange;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

/** @mixin Order */
class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $items = $this->items->map(fn (OrderItem $item) => [
            'id' => $item->position,
            'clientName' => $item->client_name,
            'quantity' => $item->quantity,
            'unit' => $item->unit,
            'supplierName' => $item->supplier_name,
            'supplierSku' => $item->supplier_sku,
            'shippingEta' => $item->shipping_eta,
            'status' => $item->status,
            'unitPriceKopecks' => $item->unit_price_kopecks,
            'lineTotalKopecks' => $item->lineTotal(),
        ]);

        return [
            'number' => $this->number,
            'version' => $this->version,
            'isDemo' => $this->is_demo && $this->number === Order::DEMO_NUMBER,
            'payer' => Arr::only($this->payer, ['name', 'inn', 'kpp', 'address', 'email']),
            'stage' => $this->stage,
            'stageHistory' => $this->whenLoaded('stageChanges', fn () => $this->stageChanges->map(
                fn (OrderStageChange $change) => [
                    'from' => $change->from_stage,
                    'to' => $change->to_stage,
                    'changedAt' => $change->changed_at->toIso8601String(),
                ]
            )),
            'paymentStatus' => $this->payment_status,
            'processedCount' => $items->where('status', 'matched')->count(),
            'totalCount' => $items->count(),
            'totalKopecks' => $items->sum('lineTotalKopecks'),
            'invoice' => [
                'available' => $this->invoiceAvailable(),
                'needsUpdate' => $this->invoice_needs_update,
            ],
            'items' => $items,
        ];
    }
}
