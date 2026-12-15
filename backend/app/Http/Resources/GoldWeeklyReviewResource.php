<?php

namespace App\Http\Resources;

use App\Models\GoldWeeklyReview;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GoldWeeklyReviewResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return ['week_start' => $this->week_start, 'revision' => $this->revision ?? 0, ...$this->resource->only(GoldWeeklyReview::FIELDS), 'saved_at' => $this->updated_at?->toISOString()];
    }
}
