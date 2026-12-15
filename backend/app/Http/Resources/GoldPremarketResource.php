<?php

namespace App\Http\Resources;

use App\Models\GoldPremarket;
use App\Models\GoldPremarketImage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GoldPremarketResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $fields = [];
        foreach (GoldPremarket::FIELDS as $field) {
            $fields[$field] = $this->resource->getAttribute($field);
        }

        return [
            'trading_date' => $this->trading_date,
            ...$fields,
            'saved_at' => $this->updated_at?->toISOString(),
            'images' => $this->images->map(fn (GoldPremarketImage $image): array => [
                'id' => $image->id, 'name' => $image->name,
                'url' => '/api/gold-premarket-images/'.$image->id.(($request->header('X-Metal-Instrument') ?? $request->query('instrument')) === 'silver100' ? '?instrument=silver100' : ''),
            ]),
        ];
    }
}
