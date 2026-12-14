<?php

namespace App\Http\Resources;

use App\GoldAnalysisUploads;
use App\Models\GoldAnalysisImage;
use App\Models\GoldTradingSetup;
use Brick\Math\BigDecimal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class GoldTradingPlanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $setups = $this->setups;
        $total = $setups->reduce(fn (BigDecimal $sum, GoldTradingSetup $setup): BigDecimal => $sum->plus($setup->expected_profit ?? '0.00'), BigDecimal::of('0.00'));

        return [
            'trading_date' => $this->trading_date,
            'saved_at' => $this->updated_at?->toISOString(),
            'setups' => $setups->map(fn (GoldTradingSetup $setup): array => [
                ...Arr::only($setup->toArray(), ['key', ...GoldTradingSetup::FIELDS]),
                'images' => $setup->images->map(fn (GoldAnalysisImage $image): array => GoldAnalysisUploads::serialize($image)),
            ]),
            'summary' => [
                'expected_trades' => $setups->count(),
                'expected_profit' => (string) $total,
                'profit_incomplete' => $setups->contains(fn (GoldTradingSetup $setup): bool => $setup->expected_profit === null),
            ],
        ];
    }
}
