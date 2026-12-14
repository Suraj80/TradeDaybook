<?php

namespace App\Http\Resources;

use App\GoldAnalysisUploads;
use App\Models\GoldAnalysisImage;
use App\Models\GoldPostmarket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GoldPostmarketResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $values = [];
        foreach (GoldPostmarket::FIELDS as $field) {
            $values[$field] = $this->resource->getAttribute($field);
        }

        return [
            'trading_date' => $this->trading_date,
            'saved_at' => $this->updated_at?->toISOString(),
            ...$values,
            'images' => $this->images->map(fn (GoldAnalysisImage $image): array => GoldAnalysisUploads::serialize($image)),
        ];
    }
}
