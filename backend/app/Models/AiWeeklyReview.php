<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'week_start', 'instrument', 'status', 'source_hash', 'source_snapshot', 'source_summary', 'prompt_version', 'model', 'output', 'error_code', 'input_tokens', 'output_tokens', 'duration_ms'])]
class AiWeeklyReview extends Model
{
    protected function casts(): array
    {
        return ['source_snapshot' => 'array', 'source_summary' => 'array', 'output' => 'array', 'input_tokens' => 'integer', 'output_tokens' => 'integer', 'duration_ms' => 'integer'];
    }
}
