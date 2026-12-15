<?php

namespace App\Http\Controllers;

use App\GoldJournalSummary;
use App\Models\GoldJournalTrade;
use App\Models\GoldPostmarket;
use App\Models\GoldPremarket;
use App\Models\GoldTradingPlan;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GoldCalendarController extends Controller
{
    public function index(Request $request, string $month): JsonResponse
    {
        validator(['month' => $month], ['month' => ['required', 'date_format:Y-m', 'regex:/^[1-9]\d{3}-(0[1-9]|1[0-2])$/']])->validate();
        $start = CarbonImmutable::parse($month.'-01');
        $range = [$start->format('Y-m-d'), $start->endOfMonth()->format('Y-m-d')];
        $owner = $request->user()->id;
        $preparation = GoldPremarket::query()->where('user_id', $owner)->whereBetween('trading_date', $range)->pluck('trading_date');
        $plans = GoldTradingPlan::query()->where('user_id', $owner)->whereBetween('trading_date', $range)->pluck('trading_date');
        $reviews = GoldPostmarket::query()->where('user_id', $owner)->whereBetween('trading_date', $range)->get(['trading_date', 'activity', 'net_pnl'])->groupBy('trading_date');
        $trades = GoldJournalTrade::query()->where('user_id', $owner)->whereBetween('trading_date', $range)->get(['trading_date', 'exit_at', 'net_pnl'])->groupBy('trading_date');
        $dates = $preparation->merge($plans)->merge($reviews->keys())->merge($trades->keys())->unique()->sort()->values();
        $days = $dates->map(function (string $date) use ($preparation, $plans, $reviews, $trades): array {
            $journal = GoldJournalSummary::fromTrades($trades->get($date, collect()));
            $dayReviews = $reviews->get($date, collect());
            $review = $dayReviews->first();
            $manual = $dayReviews->whereNotNull('net_pnl')->reduce(fn (BigDecimal $sum, GoldPostmarket $item): BigDecimal => $sum->plus($item->net_pnl), BigDecimal::of('0.00'));
            $manualNet = $dayReviews->whereNotNull('net_pnl')->isEmpty() ? null : (string) $manual;
            $hasTrades = $journal['trade_count'] > 0;
            $planned = $preparation->contains($date) || $plans->contains($date);
            $noTrade = ! $hasTrades && ! $dayReviews->contains('activity', 'Traded') && $dayReviews->contains('activity', 'No trade');
            $traded = $hasTrades || $dayReviews->contains('activity', 'Traded');
            $statuses = array_values(array_filter([$planned ? 'Planned' : null, $traded ? 'Traded' : null, $review !== null ? 'Reviewed' : null, $noTrade ? 'No trade' : null]));

            return ['trading_date' => $date, 'status' => $noTrade ? 'No trade' : ($review !== null ? 'Reviewed' : ($traded ? 'Traded' : 'Planned')),
                'statuses' => $statuses, 'net_pnl' => $hasTrades ? $journal['net_pnl'] : $manualNet,
                'pnl_source' => $hasTrades ? 'journal' : ($manualNet !== null ? 'manual' : null),
                'provisional' => $hasTrades ? $journal['provisional'] : $dayReviews->contains(fn (GoldPostmarket $item): bool => $item->activity === 'Traded' && $item->net_pnl === null),
                'trade_count' => $journal['trade_count'], 'closed_count' => $journal['closed_count'], 'open_count' => $journal['open_count'], 'pending_count' => $journal['pending_count']];
        });
        $known = $days->whereNotNull('net_pnl');
        $net = BigDecimal::of('0.00');
        foreach ($known as $day) {
            $net = $net->plus($day['net_pnl']);
        }

        return response()->json(['data' => ['month' => $month, 'days' => $days, 'summary' => [
            'net_pnl' => $known->isEmpty() ? null : (string) $net,
            'recorded_trades' => $days->sum('trade_count'), 'open_trades' => $days->sum('open_count'),
            'reviewed_days' => $days->filter(fn (array $day): bool => in_array('Reviewed', $day['statuses'], true))->count(),
            'no_trade_days' => $days->where('status', 'No trade')->count(),
            'incomplete_days' => $days->where('provisional', true)->count(),
            'active_days' => $days->count(), 'result_days' => $known->count(),
        ]]]);
    }
}
