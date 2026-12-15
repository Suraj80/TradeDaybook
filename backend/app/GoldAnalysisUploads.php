<?php

namespace App;

use App\Models\GoldAnalysisImage;
use App\Models\GoldJournalTrade;
use App\Models\GoldPlaybookSetup;
use App\Models\GoldPostmarket;
use App\Models\GoldTradingSetup;
use App\Models\PersonalNote;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

class GoldAnalysisUploads
{
    public static function rules(string $prefix): array
    {
        return [$prefix => ['sometimes', 'array', 'max:10'], $prefix.'.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']];
    }

    public static function validateTotal(Validator $validator, array $files): void
    {
        if ($validator->errors()->isNotEmpty()) {
            return;
        }
        $files = collect($files)->flatten();
        if ($files->count() > 10 || $files->sum(fn (UploadedFile $file): int => $file->getSize()) > 7 * 1024 * 1024) {
            $validator->errors()->add('images', 'Choose up to 10 new images totaling 7 MB or less per save.');
        }
    }

    public static function store(GoldTradingSetup|GoldPostmarket|GoldJournalTrade|GoldPlaybookSetup|PersonalNote $parent, array $files, int $userId, array &$createdPaths): void
    {
        foreach ($files as $file) {
            $checksum = hash_file('sha256', $file->getRealPath());
            if ($parent->images()->where('checksum', $checksum)->exists()) {
                continue;
            }
            $path = $file->store(($parent instanceof PersonalNote ? 'personal-notes/' : 'gold-analysis/').$userId, 'local');
            abort_if($path === false, 500, 'The image could not be stored. Please try again.');
            $createdPaths[] = $path;
            $parent->images()->create(['path' => $path, 'checksum' => $checksum, 'name' => Str::limit($file->getClientOriginalName(), 250, '')]);
        }
    }

    public static function serialize(GoldAnalysisImage $image): array
    {
        return ['id' => $image->id, 'name' => $image->name, 'url' => '/api/gold-analysis-images/'.$image->id.((request()->header('X-Metal-Instrument') ?? request()->query('instrument')) === 'silver100' ? '?instrument=silver100' : '')];
    }
}
