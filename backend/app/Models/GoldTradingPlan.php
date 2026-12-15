<?php

namespace App\Models;

use Database\Factories\GoldTradingPlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'trading_date'])]
class GoldTradingPlan extends Model
{
    /** @use HasFactory<GoldTradingPlanFactory> */
    use HasFactory;

    use MetalInstrument;

    protected function casts(): array
    {
        return [];
    }

    public function setups(): HasMany
    {
        return $this->hasMany(GoldTradingSetup::class)->orderBy('position')->orderBy('id');
    }
}
