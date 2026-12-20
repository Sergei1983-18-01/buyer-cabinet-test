<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'position', 'client_name', 'quantity', 'unit', 'status',
        'supplier_name', 'supplier_sku', 'unit_price_kopecks', 'shipping_eta',
    ];

    protected $casts = ['quantity' => 'integer', 'unit_price_kopecks' => 'integer'];

    public function lineTotal(): ?int
    {
        return $this->status === 'matched' ? $this->quantity * $this->unit_price_kopecks : null;
    }

    public static function attributesFor(array $row): array
    {
        $matched = $row['status'] === 'matched';

        return [
            'client_name' => $row['clientName'],
            'quantity' => (int) $row['quantity'],
            'unit' => $row['unit'],
            'status' => $row['status'],
            'supplier_name' => $matched ? $row['supplierName'] : null,
            'supplier_sku' => $matched ? ($row['supplierSku'] ?? null) : null,
            'unit_price_kopecks' => $matched ? (int) $row['unitPriceKopecks'] : null,
            'shipping_eta' => $matched ? ($row['shippingEta'] ?? null) : null,
        ];
    }
}
