<?php

namespace App\Models;

use Database\Factories\GoldJournalTradeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['user_id', 'trading_date', 'key', 'revision', 'contract', 'side', 'entry_at', 'exit_at', 'entry_price', 'exit_price', 'actual_stop', 'lots', 'charges', 'net_pnl', 'session', 'adherence', 'notes', 'setup_key', 'planned_setup', 'playbook_key', 'playbook_setup', 'trade_type'])]
class GoldJournalTrade extends Model
{
    /** @use HasFactory<GoldJournalTradeFactory> */
    use HasFactory;

    use MetalInstrument;

    use SoftDeletes;

    public const FIELDS = ['contract', 'side', 'entry_price', 'exit_price', 'actual_stop', 'lots', 'charges', 'net_pnl', 'session', 'adherence', 'notes', 'setup_key', 'playbook_key', 'trade_type'];

    protected function casts(): array
    {
        return ['entry_at' => 'immutable_datetime', 'exit_at' => 'immutable_datetime', 'entry_price' => 'decimal:4', 'exit_price' => 'decimal:4', 'actual_stop' => 'decimal:4', 'charges' => 'decimal:2', 'net_pnl' => 'decimal:2', 'lots' => 'integer', 'revision' => 'integer', 'planned_setup' => 'array', 'playbook_setup' => 'array'];
    }

    public function images(): HasMany
    {
        return $this->hasMany(GoldAnalysisImage::class)->orderBy('id');
    }
}
