<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PriceAlertResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $currentPrice = $this->gadget?->current_price;

        return [
            'id' => $this->id,
            'gadget_id' => (int) $this->gadget_id,
            'threshold_price' => (int) $this->threshold_price,
            'note' => $this->note,
            'is_triggered' => $currentPrice !== null && (int) $currentPrice <= (int) $this->threshold_price,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
