<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Order extends Model
{
    public const DEMO_NUMBER = '853933';

    protected $casts = [
        'payer' => 'array',
        'is_demo' => 'boolean',
        'invoice_needs_update' => 'boolean',
        'version' => 'integer',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('position');
    }

    public function stageChanges(): HasMany
    {
        return $this->hasMany(OrderStageChange::class)->orderByDesc('id');
    }

    public function invoiceAvailable(): bool
    {
        return $this->invoice_path && ! $this->invoice_needs_update
            && $this->payment_status !== 'unbilled'
            && Storage::disk('local')->exists($this->invoice_path);
    }

    // The submitted list is the entire order. Line numbers are local to this order.
    public function replaceItems(array $rows): void
    {
        $existing = $this->items()->get()->keyBy('position');
        $changed = $existing->count() !== count($rows);

        foreach ($rows as $index => $row) {
            $position = $index + 1;
            $item = $existing->get($position) ?? $this->items()->make(['position' => $position]);
            $item->fill(OrderItem::attributesFor($row));

            if ($item->isDirty()) {
                $changed = true;
                $item->save();
            }
        }

        $this->items()->where('position', '>', count($rows))->delete();
        $this->unsetRelation('items');

        if ($changed && $this->invoice_path) {
            $this->invoice_needs_update = true;
        }
    }
}
