<?php

namespace App\Http\Resources;

use App\GoldAnalysisUploads;
use App\Models\GoldAnalysisImage;
use App\Models\GoldPlaybookSetup;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GoldPlaybookSetupResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return ['key' => $this->key, 'revision' => $this->revision ?? 0, 'instrument' => 'Gold Petal',
            ...$this->resource->only(GoldPlaybookSetup::FIELDS), 'saved_at' => $this->updated_at?->toISOString(),
            'images' => $this->images->map(fn (GoldAnalysisImage $image): array => GoldAnalysisUploads::serialize($image))];
    }
}
