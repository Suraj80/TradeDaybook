<?php

namespace App\Http\Resources;

use App\GoldAnalysisUploads;
use App\Models\GoldAnalysisImage;
use App\Models\GoldJournalTrade;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GoldJournalTradeResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $values = [];
        foreach (GoldJournalTrade::FIELDS as $field) {
            $values[$field] = $this->resource->getAttribute($field);
        }

        return [...$values, 'key' => $this->key, 'trading_date' => $this->trading_date, 'instrument' => $this->instrument ?? GoldJournalTrade::selectedInstrument(), 'revision' => $this->revision ?? 0,
            'entry_at' => $this->entry_at?->setTimezone('Asia/Kolkata')->format('Y-m-d\TH:i'),
            'exit_at' => $this->exit_at?->setTimezone('Asia/Kolkata')->format('Y-m-d\TH:i'),
            'status' => $this->exit_at === null ? 'Open' : 'Closed', 'planned_setup' => $this->planned_setup,
            'playbook_setup' => $this->playbook_setup,
            'saved_at' => $this->updated_at?->toISOString(),
            'images' => $this->images->map(fn (GoldAnalysisImage $image): array => GoldAnalysisUploads::serialize($image))];
    }
}
