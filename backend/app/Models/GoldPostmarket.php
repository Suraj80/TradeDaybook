<?php

namespace App\Models;

use Database\Factories\GoldPostmarketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'trading_date', 'activity', 'no_trade_reason', 'net_pnl', 'adherence', 'review_notes', 'next_improvement', 'rating'])]
class GoldPostmarket extends Model
{
    /** @use HasFactory<GoldPostmarketFactory> */
    use HasFactory;

    use MetalInstrument;

    public const FIELDS = ['activity', 'no_trade_reason', 'net_pnl', 'adherence', 'review_notes', 'next_improvement', 'rating'];

    protected function casts(): array
    {
        return ['net_pnl' => 'decimal:2', 'rating' => 'integer'];
    }

    public function images(): HasMany
    {
        return $this->hasMany(GoldAnalysisImage::class)->orderBy('id');
    }
}
