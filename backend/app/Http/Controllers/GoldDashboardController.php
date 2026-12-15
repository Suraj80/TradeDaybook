<?php

namespace App\Http\Controllers;

use App\GoldJournalSummary;
use App\GoldWeeklyReport;
use App\Models\GoldJournalTrade;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GoldDashboardController extends Controller
{
    public function show(Request $request, string $date): JsonResponse
    {
        validator(['date' => $date], ['date' => ['required', 'date_format:Y-m-d', 'after_or_equal:1000-01-08', 'before_or_equal:9998-12-20']])->validate();
        $request->validate(['period' => ['sometimes', 'in:monthly,yearly']]);
        $period = $request->input('period', 'monthly');
        $anchor = CarbonImmutable::parse($date, 'Asia/Kolkata');
        $start = $period === 'yearly' ? $anchor->startOfYear() : $anchor->startOfMonth();
        $end = ($period === 'yearly' ? $anchor->endOfYear() : $anchor->endOfMonth())->startOfDay();
        $previousStart = $period === 'yearly' ? $start->subYear() : $start->subMonthNoOverflow();
        $owner = $request->user()->id;
        $report = GoldWeeklyReport::build($owner, $start, [], $end);
        $previous = GoldJournalSummary::fromTrades(GoldJournalTrade::query()->where('user_id', $owner)->whereBetween('trading_date', [$previousStart->format('Y-m-d'), $start->subDay()->format('Y-m-d')])->get());
        $current = $report['summary'];
        $delta = $current['net_pnl'] !== null && $previous['net_pnl'] !== null ? (string) BigDecimal::of($current['net_pnl'])->minus($previous['net_pnl']) : null;

        $points = $period === 'yearly' ? collect(range(0, 11))->map(function (int $offset) use ($start, $report): array {
            $month = $start->addMonths($offset);

            return ['trading_date' => $month->format('Y-m-d'), 'summary' => $report['monthly_summaries']->get($month->format('Y-m'), GoldJournalSummary::fromTrades(collect()))];
        }) : $report['days']->map(fn (array $day): array => ['trading_date' => $day['trading_date'], 'summary' => $day['summary']]);

        return response()->json(['data' => ['date' => $date, 'period' => $period, 'period_start' => $start->format('Y-m-d'), 'period_end' => $end->format('Y-m-d'),
            'summary' => $current, 'adherence' => $report['adherence'], 'coverage' => $report['coverage'],
            'comparison' => ['previous_net_pnl' => $previous['net_pnl'], 'delta' => $delta, 'provisional' => $current['provisional'] || $previous['provisional']],
            'chart' => ['granularity' => $period === 'yearly' ? 'monthly' : 'daily', 'points' => $points],
            'instruments' => $report['instrument_summaries']->map(fn (array $summary, string $instrument): array => ['name' => $instrument === 'silver100' ? 'Silver100' : 'Gold Petal', 'summary' => $summary])->values(),
            'recent_trades' => $report['trades']->reverse()->sortByDesc('entry_at')->take(5)->values()]]);
    }
}
