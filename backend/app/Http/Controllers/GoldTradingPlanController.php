<?php

namespace App\Http\Controllers;

use App\GoldAnalysisUploads;
use App\Http\Requests\SaveGoldTradingPlanRequest;
use App\Http\Resources\GoldTradingPlanResource;
use App\Models\GoldPremarket;
use App\Models\GoldTradingPlan;
use App\Models\GoldTradingSetup;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class GoldTradingPlanController extends Controller
{
    public function show(Request $request, string $date): GoldTradingPlanResource
    {
        $this->validateDate($date);
        $attributes = ['user_id' => $request->user()->id, 'trading_date' => $date];
        $plan = GoldTradingPlan::query()->where($attributes)->first() ?? new GoldTradingPlan($attributes);

        return $this->respond($request, $plan);
    }

    public function update(SaveGoldTradingPlanRequest $request, string $date): GoldTradingPlanResource
    {
        $this->validateDate($date);
        $createdPaths = [];
        $removedPaths = [];
        try {
            $plan = DB::transaction(function () use ($request, $date, &$createdPaths, &$removedPaths): GoldTradingPlan {
                $plan = GoldTradingPlan::query()->firstOrCreate(['user_id' => $request->user()->id, 'trading_date' => $date]);
                $plan = GoldTradingPlan::query()->whereKey($plan->id)->lockForUpdate()->firstOrFail();
                $keys = [];
                foreach ($request->validated('setups') as $index => $data) {
                    $key = $data['key'] ?? (string) Str::uuid();
                    $setup = $plan->setups()->firstOrNew(['key' => $key]);
                    $hasContent = collect(Arr::except($data, ['key']))->contains(fn (mixed $value): bool => filled($value));
                    if (! $hasContent && (! $setup->exists || ! $setup->images()->exists())) {
                        continue;
                    }
                    $setup->fill(array_replace(array_fill_keys(GoldTradingSetup::FIELDS, null), Arr::only($data, GoldTradingSetup::FIELDS)));
                    $setup->position = count($keys);
                    $setup->save();
                    GoldAnalysisUploads::store($setup, $request->file('setups.'.$index.'.images', []), $request->user()->id, $createdPaths);
                    $keys[] = $key;
                }
                $removed = $plan->setups()->whereNotIn('key', $keys)->with('images')->get();
                foreach ($removed as $setup) {
                    array_push($removedPaths, ...$setup->images->pluck('path')->all());
                    $setup->delete();
                }
                $plan->touch();

                return $plan;
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($createdPaths);
            throw $exception;
        }
        if ($removedPaths !== []) {
            Storage::disk('local')->delete($removedPaths);
        }

        return $this->respond($request, $plan);
    }

    private function respond(Request $request, GoldTradingPlan $plan): GoldTradingPlanResource
    {
        if ($plan->exists) {
            $plan->load('setups.images');
        } else {
            $plan->setRelation('setups', collect());
        }
        $pre = GoldPremarket::query()->where('user_id', $request->user()->id)->where('trading_date', $plan->trading_date)->first();

        return GoldTradingPlanResource::make($plan)->additional(['reference' => $pre === null ? null : [
            'bias' => $pre->bias, 'support_price' => $pre->support_price, 'resistance_price' => $pre->resistance_price,
            'max_daily_loss' => $pre->max_daily_loss, 'max_lots' => $pre->max_lots,
        ]]);
    }

    private function validateDate(string $date): void
    {
        validator(['trading_date' => $date], ['trading_date' => ['required', 'date_format:Y-m-d']])->validate();
    }
}
