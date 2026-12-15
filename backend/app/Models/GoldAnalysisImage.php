<?php

namespace App\Models;

use Database\Factories\GoldAnalysisImageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['gold_trading_setup_id', 'gold_postmarket_id', 'gold_journal_trade_id', 'gold_playbook_setup_id', 'personal_note_id', 'path', 'name', 'checksum'])]
#[Hidden(['path', 'checksum'])]
class GoldAnalysisImage extends Model
{
    /** @use HasFactory<GoldAnalysisImageFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [];
    }
}
