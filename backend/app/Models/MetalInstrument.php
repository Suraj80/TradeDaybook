<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;

trait MetalInstrument
{
    protected static function bootMetalInstrument(): void
    {
        static::addGlobalScope('instrument', function (Builder $query): void {
            if (request()->query('instrument') !== 'all' || ! request()->isMethod('get') || ! request()->is('api/gold-dashboard/*', 'api/gold-calendar/*', 'api/gold-weekly-review/*/report')) {
                $query->where($query->getModel()->qualifyColumn('instrument'), self::selectedInstrument());
            }
        });
        static::creating(function (self $record): void {
            $record->instrument = self::selectedInstrument();
        });
    }

    public static function selectedInstrument(): string
    {
        $value = request()->header('X-Metal-Instrument') ?? request()->query('instrument', 'gold_petal');

        return $value === 'silver100' ? 'silver100' : 'gold_petal';
    }
}
