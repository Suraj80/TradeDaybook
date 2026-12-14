<?php

namespace App\Models;

use Database\Factories\GoldTradingSetupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['gold_trading_plan_id', 'key', 'position', 'side', 'trigger', 'entry_price', 'stop_price', 'target_price', 'lots', 'expected_profit', 'notes'])]
class GoldTradingSetup extends Model
{
    /** @use HasFactory<GoldTradingSetupFactory> */
    use HasFactory;

    public const FIELDS = ['side', 'trigger', 'entry_price', 'stop_price', 'target_price', 'lots', 'expected_profit', 'notes'];

    protected function casts(): array
    {
        return ['entry_price' => 'decimal:4', 'stop_price' => 'decimal:4', 'target_price' => 'decimal:4', 'expected_profit' => 'decimal:2', 'lots' => 'integer'];
    }

    public function images(): HasMany
    {
        return $this->hasMany(GoldAnalysisImage::class)->orderBy('id');
    }
}
