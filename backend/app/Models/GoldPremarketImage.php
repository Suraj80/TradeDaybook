<?php

namespace App\Models;

use Database\Factories\GoldPremarketImageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['gold_premarket_id', 'path', 'name', 'checksum'])]
#[Hidden(['path', 'checksum'])]
class GoldPremarketImage extends Model
{
    /** @use HasFactory<GoldPremarketImageFactory> */
    use HasFactory;
}
