<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveGoldPremarketRequest;
use App\Http\Resources\GoldPremarketResource;
use App\Models\GoldPremarket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class GoldPremarketController extends Controller
{
    public function show(Request $request, string $date): GoldPremarketResource
    {
        $this->validateDate($date);
        $attributes = ['user_id' => $request->user()->id, 'trading_date' => $date];
        $premarket = GoldPremarket::query()->where($attributes)->first() ?? new GoldPremarket($attributes);
        $context = DB::table('metal_daily_contexts')->where($attributes)->first();
        if ($context !== null) {
            $premarket->dxy_direction = $context->dxy_direction;
            $premarket->treasury_direction = $context->treasury_direction;
        }
        if ($premarket->exists) {
            $premarket->load('images');
        } else {
            $premarket->setRelation('images', collect());
        }

        return GoldPremarketResource::make($premarket);
    }

    public function update(SaveGoldPremarketRequest $request, string $date): GoldPremarketResource
    {
        $this->validateDate($date);
        $values = array_replace(array_fill_keys(GoldPremarket::FIELDS, null), $request->safe()->only(GoldPremarket::FIELDS));
        $createdPaths = [];
        try {
            $premarket = DB::transaction(function () use ($request, $date, $values, &$createdPaths): GoldPremarket {
                DB::table('metal_daily_contexts')->updateOrInsert(
                    ['user_id' => $request->user()->id, 'trading_date' => $date],
                    ['dxy_direction' => $values['dxy_direction'], 'treasury_direction' => $values['treasury_direction'], 'updated_at' => now()],
                );
                $premarket = GoldPremarket::query()->updateOrCreate(
                    ['user_id' => $request->user()->id, 'trading_date' => $date], $values,
                );
                GoldPremarket::query()->whereKey($premarket->id)->lockForUpdate()->firstOrFail();
                foreach ($request->file('images', []) as $image) {
                    $checksum = hash_file('sha256', $image->getRealPath());
                    if ($premarket->images()->where('checksum', $checksum)->exists()) {
                        continue;
                    }
                    $path = $image->store('premarket-plans/'.$request->user()->id, 'local');
                    abort_if($path === false, 500, 'The plan image could not be stored. Please try again.');
                    $createdPaths[] = $path;
                    $premarket->images()->create([
                        'path' => $path, 'checksum' => $checksum,
                        'name' => Str::limit($image->getClientOriginalName(), 250, ''),
                    ]);
                }
                if ($createdPaths !== []) {
                    $premarket->touch();
                }

                return $premarket;
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($createdPaths);
            throw $exception;
        }

        return GoldPremarketResource::make($premarket->load('images'));
    }

    private function validateDate(string $date): void
    {
        validator(['trading_date' => $date], ['trading_date' => ['required', 'date_format:Y-m-d']])->validate();
    }
}
