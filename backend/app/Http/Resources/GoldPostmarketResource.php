<?php

namespace App\Http\Resources;

use App\GoldAnalysisUploads;
use App\Models\GoldAnalysisImage;
use App\Models\GoldPostmarket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GoldPostmarketResource extends JsonResource
{
    public function __construct(mixed $resource, private array $journal = [], private array $trades = [], private array $risk = [])
    {
        parent::__construct($resource);
    }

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
            'journal' => $this->journal,
            'trades' => $this->trades,
            'risk' => $this->risk,
            'pnl_source' => ($this->journal['trade_count'] ?? 0) > 0 ? 'journal' : 'manual',
            'effective_net_pnl' => ($this->journal['trade_count'] ?? 0) > 0 ? $this->journal['net_pnl'] : $this->net_pnl,
            'effective_activity' => ($this->journal['trade_count'] ?? 0) > 0 ? 'Traded' : $this->activity,
            'images' => $this->images->map(fn (GoldAnalysisImage $image): array => GoldAnalysisUploads::serialize($image)),
        ];
    }
}
