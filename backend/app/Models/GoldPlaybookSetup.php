<?php

namespace App\Models;

use Database\Factories\GoldPlaybookSetupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['user_id', 'key', 'revision', 'name', 'entry_rules', 'invalidation', 'exit_plan'])]
class GoldPlaybookSetup extends Model
{
    /** @use HasFactory<GoldPlaybookSetupFactory> */
    use HasFactory;

    use MetalInstrument;

    use SoftDeletes;

    public const FIELDS = ['name', 'entry_rules', 'invalidation', 'exit_plan'];

    protected function casts(): array
    {
        return ['revision' => 'integer'];
    }

    public function images(): HasMany
    {
        return $this->hasMany(GoldAnalysisImage::class)->orderBy('id');
    }
}
