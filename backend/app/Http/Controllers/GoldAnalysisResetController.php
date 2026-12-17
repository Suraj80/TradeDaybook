<?php

namespace App\Http\Controllers;

use App\Models\GoldJournalTrade;
use App\Models\GoldPostmarket;
use App\Models\GoldPremarket;
use App\Models\GoldTradingPlan;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class GoldAnalysisResetController extends Controller
{
    public function destroy(Request $request, string $date): Response
    {
        validator(['trading_date' => $date], ['trading_date' => ['required', 'date_format:Y-m-d']])->validate();
        $owner = $request->user()->id;
        $instrument = GoldPremarket::selectedInstrument();
        $paths = DB::transaction(function () use ($owner, $date, $instrument): array {
            $attributes = ['user_id' => $owner, 'trading_date' => $date];
            $paths = [];
            $premarket = GoldPremarket::query()->where($attributes)->with('images')->first();
            $plan = GoldTradingPlan::query()->where($attributes)->with('setups.images')->first();
            $postmarket = GoldPostmarket::query()->where($attributes)->with('images')->first();

            if ($premarket !== null) {
                array_push($paths, ...$premarket->images->pluck('path')->all());
                $premarket->delete();
            }
            if ($plan !== null) {
                foreach ($plan->setups as $setup) {
                    array_push($paths, ...$setup->images->pluck('path')->all());
                }
                $plan->delete();
            }
            if ($postmarket !== null) {
                array_push($paths, ...$postmarket->images->pluck('path')->all());
                $postmarket->delete();
            }

            $otherMetalHasRecords = GoldPremarket::withoutGlobalScope('instrument')->where($attributes)->where('instrument', '!=', $instrument)->exists()
                || GoldTradingPlan::withoutGlobalScope('instrument')->where($attributes)->where('instrument', '!=', $instrument)->exists()
                || GoldPostmarket::withoutGlobalScope('instrument')->where($attributes)->where('instrument', '!=', $instrument)->exists()
                || GoldJournalTrade::withoutGlobalScope('instrument')->where($attributes)->where('instrument', '!=', $instrument)->exists();
            if (! $otherMetalHasRecords) {
                DB::table('metal_daily_contexts')->where($attributes)->delete();
            }

            return $paths;
        });

        Storage::disk('local')->delete($paths);

        return response()->noContent();
    }
}
