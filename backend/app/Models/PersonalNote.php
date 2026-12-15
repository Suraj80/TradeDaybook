<?php

namespace App\Models;

use Database\Factories\PersonalNoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['user_id', 'key', 'revision', 'title', 'body', 'color', 'pinned', 'archived'])]
class PersonalNote extends Model
{
    /** @use HasFactory<PersonalNoteFactory> */
    use HasFactory;

    use SoftDeletes;

    public const FIELDS = ['title', 'body', 'color', 'pinned', 'archived'];

    public const COLORS = ['default', 'yellow', 'green', 'blue', 'pink', 'purple'];

    protected $attributes = ['color' => 'default', 'pinned' => false, 'archived' => false, 'revision' => 0];

    protected function casts(): array
    {
        return ['revision' => 'integer', 'pinned' => 'boolean', 'archived' => 'boolean'];
    }

    public function images(): HasMany
    {
        return $this->hasMany(GoldAnalysisImage::class)->orderBy('id');
    }
}
