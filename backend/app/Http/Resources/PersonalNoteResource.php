<?php

namespace App\Http\Resources;

use App\GoldAnalysisUploads;
use App\Models\GoldAnalysisImage;
use App\Models\PersonalNote;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PersonalNoteResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return ['key' => $this->key, 'revision' => $this->revision, ...$this->resource->only(PersonalNote::FIELDS),
            'saved_at' => $this->updated_at?->toISOString(), 'deleted_at' => $this->deleted_at?->toISOString(),
            'images' => $this->images->map(fn (GoldAnalysisImage $image): array => GoldAnalysisUploads::serialize($image))];
    }
}
