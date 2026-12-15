<?php

namespace App\Http\Controllers;

use App\GoldAnalysisUploads;
use App\GoldJournalSummary;
use App\GoldRiskChecks;
use App\Http\Requests\SaveGoldPostmarketRequest;
use App\Http\Resources\GoldJournalTradeResource;
use App\Http\Resources\GoldPostmarketResource;
use App\Http\Resources\GoldTradingPlanResource;
use App\Models\GoldJournalTrade;
use App\Models\GoldPostmarket;
use App\Models\GoldTradingPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class GoldPostmarketController extends Controller
{
    public function show(Request $request, string $date): GoldPostmarketResource
    {
        $this->validateDate($date);
        $attributes = ['user_id' => $request->user()->id, 'trading_date' => $date];
        $review = GoldPostmarket::query()->where($attributes)->first() ?? new GoldPostmarket($attributes);

        return $this->respond($request, $review);
    }

    public function update(SaveGoldPostmarketRequest $request, string $date): GoldPostmarketResource
    {
        $this->validateDate($date);
        $createdPaths = [];
        try {
            $review = DB::transaction(function () use ($request, $date, &$createdPaths): GoldPostmarket {
                $values = array_replace(array_fill_keys(GoldPostmarket::FIELDS, null), $request->safe()->only(GoldPostmarket::FIELDS));
                $journal = GoldJournalSummary::forDay($request->user()->id, $date);
                if ($journal['trade_count'] > 0) {
                    unset($values['net_pnl']);
                    $values['activity'] = 'Traded';
                }
                $review = GoldPostmarket::query()->updateOrCreate(['user_id' => $request->user()->id, 'trading_date' => $date], $values);
                GoldPostmarket::query()->whereKey($review->id)->lockForUpdate()->firstOrFail();
                GoldAnalysisUploads::store($review, $request->file('images', []), $request->user()->id, $createdPaths);
                $review->touch();

                return $review;
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($createdPaths);
            throw $exception;
        }

        return $this->respond($request, $review);
    }

    private function respond(Request $request, GoldPostmarket $review): GoldPostmarketResource
    {
        if ($review->exists) {
            $review->load('images');
        } else {
            $review->setRelation('images', collect());
        }
        $plan = GoldTradingPlan::query()->where('user_id', $request->user()->id)->where('trading_date', $review->trading_date)->with('setups.images')->first();

        $trades = GoldJournalTrade::query()->where('user_id', $request->user()->id)->where('trading_date', $review->trading_date)->with('images')->orderBy('entry_at')->orderBy('id')->get();

        return GoldPostmarketResource::make($review, GoldJournalSummary::fromTrades($trades), GoldJournalTradeResource::collection($trades)->resolve($request), GoldRiskChecks::forDay($request->user()->id, $review->trading_date, $trades, $review))->additional(['reference' => $plan === null ? null : GoldTradingPlanResource::make($plan)->resolve($request)]);
    }

    private function validateDate(string $date): void
    {
        validator(['trading_date' => $date], ['trading_date' => ['required', 'date_format:Y-m-d']])->validate();
    }
}
