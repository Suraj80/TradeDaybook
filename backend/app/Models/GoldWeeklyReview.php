<?php

namespace App\Models;

use Database\Factories\GoldWeeklyReviewFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'week_start', 'revision', 'went_well', 'to_improve', 'next_action'])]
class GoldWeeklyReview extends Model
{
    /** @use HasFactory<GoldWeeklyReviewFactory> */
    use HasFactory;

    use MetalInstrument;

    public const FIELDS = ['went_well', 'to_improve', 'next_action'];

    protected function casts(): array
    {
        return ['revision' => 'integer'];
    }
}
