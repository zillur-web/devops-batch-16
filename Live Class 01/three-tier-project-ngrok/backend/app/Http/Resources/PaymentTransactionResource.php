<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\PaymentTransaction */
class PaymentTransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'package_id' => $this->package_id,
            'amount' => (float) $this->amount,
            'currency' => $this->currency,
            'gateway' => $this->gateway,
            'status' => $this->status,
            'gateway_transaction_id' => $this->gateway_transaction_id,
            'paid_at' => $this->paid_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'package' => new PackageResource($this->whenLoaded('package')),
            'purchase' => $this->whenLoaded('purchase', fn () => [
                'id' => $this->purchase->id,
                'status' => $this->purchase->status,
                'starts_at' => $this->purchase->starts_at?->toISOString(),
                'ends_at' => $this->purchase->ends_at?->toISOString(),
            ]),
        ];
    }
}
