<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateOrderRequest extends FormRequest
{
    public function rules(): array
    {
        // Keep the largest possible total within the safe integer range of both PHP and JS.
        return [
            'version' => 'required|integer:strict|min:1',
            'stage' => 'required|in:received,sourcing,proposal,fulfillment',
            'paymentStatus' => 'required|in:unbilled,unpaid,paid',
            'items' => 'required|array|list|min:1|max:100',
            'items.*' => 'required|array',
            'items.*.clientName' => 'required|string|max:255',
            'items.*.quantity' => 'required|integer:strict|between:1,10000',
            'items.*.unit' => 'required|string|max:20',
            'items.*.status' => 'required|in:matched,pending',
            'items.*.supplierName' => 'required_if:items.*.status,matched|nullable|string|max:255',
            'items.*.unitPriceKopecks' => 'required_if:items.*.status,matched|nullable|integer:strict|between:1,1000000000',
            'items.*.supplierSku' => 'nullable|string|max:100',
            'items.*.shippingEta' => 'nullable|string|max:255',
        ];
    }
}
