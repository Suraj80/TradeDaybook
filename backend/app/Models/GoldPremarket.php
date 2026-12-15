<?php

namespace App\Models;

use Database\Factories\GoldPremarketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'trading_date', 'xauusd_direction', 'xagusd_direction', 'dxy_direction', 'treasury_direction', 'bias', 'support_price', 'resistance_price', 'decision', 'plan_notes', 'max_daily_loss', 'max_lots', 'events_notes'])]
class GoldPremarket extends Model
{
    /** @use HasFactory<GoldPremarketFactory> */
    use HasFactory;

    use MetalInstrument;

    public const FIELDS = ['xauusd_direction', 'xagusd_direction', 'dxy_direction', 'treasury_direction', 'bias', 'support_price', 'resistance_price', 'decision', 'plan_notes', 'max_daily_loss', 'max_lots', 'events_notes'];

    public function images(): HasMany
    {
        return $this->hasMany(GoldPremarketImage::class)->orderBy('id');
    }

    protected function casts(): array
    {
        return [
            'support_price' => 'decimal:4',
            'resistance_price' => 'decimal:4',
            'max_daily_loss' => 'decimal:2',
            'max_lots' => 'integer',
        ];
    }
}
