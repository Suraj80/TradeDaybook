<?php

namespace App;

use App\Models\GoldJournalTrade;
use App\Models\GoldPostmarket;
use App\Models\GoldPremarket;
use App\Models\GoldTradingPlan;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class GoldWeeklyReport
{
    public static function build(int $owner, CarbonImmutable $start, array $filters, ?CarbonImmutable $end = null, ?string $instrument = null): array
    {
        $end = ($end ?? $start->addDays(6))->startOfDay();
        $range = [$start->format('Y-m-d'), $end->format('Y-m-d')];
        $all = self::query(GoldJournalTrade::class, $instrument)->where('user_id', $owner)->whereBetween('trading_date', $range)->orderBy('trading_date')->orderBy('entry_at')->orderBy('id')->get();
        $reviews = self::query(GoldPostmarket::class, $instrument)->where('user_id', $owner)->whereBetween('trading_date', $range)->get(['trading_date', 'activity', 'net_pnl'])->groupBy('trading_date');
        $planned = self::query(GoldPremarket::class, $instrument)->where('user_id', $owner)->whereBetween('trading_date', $range)->pluck('trading_date')
            ->merge(self::query(GoldTradingPlan::class, $instrument)->where('user_id', $owner)->whereBetween('trading_date', $range)->pluck('trading_date'));
        $options = $all->map(fn (GoldJournalTrade $trade): array => self::setup($trade))->unique('id')->sortBy('label')->values();
        if (! empty($filters['setup']) && ! $options->contains('id', $filters['setup'])) {
            throw ValidationException::withMessages(['setup' => 'Choose a setup recorded in this week.']);
        }
        $trades = $all->filter(fn (GoldJournalTrade $trade): bool => (empty($filters['session']) || ($trade->session ?? 'Unspecified') === $filters['session']) &&
            (empty($filters['adherence']) || self::adherence($trade) === $filters['adherence']) &&
            (empty($filters['setup']) || self::setup($trade)['id'] === $filters['setup']))->values();
        $counts = [];
        foreach (['Followed', 'Partially followed', 'Broke plan', 'Unplanned', 'Unrated'] as $label) {
            $counts[$label] = $trades->filter(fn (GoldJournalTrade $trade): bool => self::adherence($trade) === $label)->count();
        }
        $rated = $counts['Followed'] + $counts['Partially followed'] + $counts['Broke plan'];
        $allByDay = $all->groupBy('trading_date');
        $filteredByDay = $trades->groupBy('trading_date');
        $days = collect(range(0, (int) $start->diffInDays($end)))->map(function (int $offset) use ($start, $allByDay, $filteredByDay, $reviews, $planned): array {
            $date = $start->addDays($offset)->format('Y-m-d');
            $allDay = $allByDay->get($date, collect());
            $dayReviews = $reviews->get($date, collect());
            $review = $dayReviews->first();
            $noTrade = $allDay->isEmpty() && ! $dayReviews->contains('activity', 'Traded') && $dayReviews->contains('activity', 'No trade');
            $manual = $dayReviews->whereNotNull('net_pnl')->reduce(fn (BigDecimal $sum, GoldPostmarket $item): BigDecimal => $sum->plus($item->net_pnl), BigDecimal::of('0.00'));

            return ['trading_date' => $date, 'reviewed' => $review !== null, 'no_trade' => $noTrade,
                'status' => $noTrade ? 'No trade' : ($review !== null ? 'Reviewed' : ($allDay->isNotEmpty() ? 'Traded' : ($planned->contains($date) ? 'Planned' : 'No entries'))),
                'total_trades' => $allDay->count(), 'summary' => GoldJournalSummary::fromTrades($filteredByDay->get($date, collect())),
                'manual_daily_pnl' => $allDay->isEmpty() && $dayReviews->whereNotNull('net_pnl')->isNotEmpty() ? (string) $manual : null];
        });

        return ['week_start' => $range[0], 'week_end' => $range[1], 'summary' => GoldJournalSummary::fromTrades($trades),
            'coverage' => ['reviewed_days' => $days->where('reviewed', true)->count(), 'no_trade_days' => $days->where('no_trade', true)->count()],
            'adherence' => ['counts' => $counts, 'rated_count' => $rated, 'rate' => $rated === 0 ? null : round(100 * $counts['Followed'] / $rated, 1)],
            'sessions' => self::groups($trades, fn (GoldJournalTrade $trade): string => $trade->session ?? 'Unspecified'),
            'adherence_results' => self::groups($trades, fn (GoldJournalTrade $trade): string => self::adherence($trade)),
            'setups' => $trades->groupBy(fn (GoldJournalTrade $trade): string => self::setup($trade)['id'])->map(fn (Collection $group, string $id): array => ['id' => $id, 'label' => self::setup($group->first())['label'], 'summary' => GoldJournalSummary::fromTrades($group)])->values(),
            'setup_options' => $options, 'days' => $days,
            'monthly_summaries' => $trades->groupBy(fn (GoldJournalTrade $trade): string => substr($trade->trading_date, 0, 7))->map(fn (Collection $group): array => GoldJournalSummary::fromTrades($group)),
            'instrument_summaries' => $trades->groupBy('instrument')->map(fn (Collection $group): array => GoldJournalSummary::fromTrades($group)),
            'trades' => $trades->map(fn (GoldJournalTrade $trade): array => ['key' => $trade->key, 'trading_date' => $trade->trading_date, 'instrument' => $trade->instrument, 'contract' => $trade->contract, 'side' => $trade->side, 'trade_type' => $trade->trade_type,
                'entry_at' => $trade->entry_at->setTimezone('Asia/Kolkata')->format('Y-m-d\TH:i'), 'status' => $trade->exit_at === null ? 'Open' : 'Closed', 'net_pnl' => $trade->exit_at === null ? null : $trade->net_pnl,
                'session' => $trade->session ?? 'Unspecified', 'adherence' => self::adherence($trade), 'setup' => self::setup($trade)['label']])];
    }

    private static function query(string $model, ?string $instrument): Builder
    {
        if ($instrument === null) {
            return $model::query();
        }

        $query = $model::withoutGlobalScope('instrument');

        return $instrument === 'all' ? $query : $query->where('instrument', $instrument);
    }

    private static function adherence(GoldJournalTrade $trade): string
    {
        if ($trade->setup_key === null || $trade->planned_setup === null || $trade->adherence === 'No plan') {
            return 'Unplanned';
        }

        return in_array($trade->adherence, ['Followed', 'Partially followed', 'Broke plan'], true) ? $trade->adherence : 'Unrated';
    }

    private static function setup(GoldJournalTrade $trade): array
    {
        if ($trade->playbook_key !== null) {
            return ['id' => 'playbook:'.$trade->playbook_key, 'label' => $trade->playbook_setup['name'] ?? 'Playbook setup'];
        }
        if ($trade->setup_key !== null) {
            return ['id' => 'plan:'.$trade->trading_date.':'.$trade->setup_key, 'label' => 'Daily setup · '.$trade->trading_date.' · '.($trade->planned_setup['trigger'] ?? $trade->planned_setup['side'] ?? 'Untitled')];
        }

        return ['id' => 'unlinked', 'label' => 'No setup linked'];
    }

    private static function groups(Collection $trades, callable $key): Collection
    {
        return $trades->groupBy($key)->map(fn (Collection $group, string $label): array => ['label' => $label, 'summary' => GoldJournalSummary::fromTrades($group)])->values();
    }
}
