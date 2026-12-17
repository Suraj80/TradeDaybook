<?php

namespace App;

use App\Models\GoldJournalTrade;
use App\Models\GoldPostmarket;
use App\Models\GoldPremarket;
use App\Models\GoldTradingPlan;
use App\Models\GoldWeeklyReview;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class AiWeeklyReviewSnapshot
{
    public static function build(int $owner, CarbonImmutable $start, string $instrument): array
    {
        $week = $start->format('Y-m-d');
        $range = [$week, $start->addDays(6)->format('Y-m-d')];
        $trades = self::query(GoldJournalTrade::class, $owner, $instrument)->whereBetween('trading_date', $range)->orderBy('trading_date')->orderBy('entry_at')->orderBy('id')->get();
        $premarkets = self::query(GoldPremarket::class, $owner, $instrument)->whereBetween('trading_date', $range)->orderBy('trading_date')->orderBy('instrument')->get();
        $plans = self::query(GoldTradingPlan::class, $owner, $instrument)->whereBetween('trading_date', $range)->with('setups')->orderBy('trading_date')->orderBy('instrument')->get();
        $postmarkets = self::query(GoldPostmarket::class, $owner, $instrument)->whereBetween('trading_date', $range)->orderBy('trading_date')->orderBy('instrument')->get();
        $reflections = self::query(GoldWeeklyReview::class, $owner, $instrument)->where('week_start', $week)->orderBy('instrument')->get();
        $context = DB::table('metal_daily_contexts')->where('user_id', $owner)->whereBetween('trading_date', $range)->orderBy('trading_date')->get(['trading_date', 'dxy_direction', 'treasury_direction', 'updated_at']);
        $report = GoldWeeklyReport::build($owner, $start, [], null, $instrument);
        $trimmed = 0;
        $clip = function (?string $value) use (&$trimmed): ?string {
            if ($value !== null && mb_strlen($value) > 1200) {
                $trimmed++;
            }

            return $value === null ? null : mb_substr($value, 0, 1200);
        };
        $shownTrades = $trades->take(100);
        $data = [
            'week_start' => $week, 'week_end' => $range[1], 'instrument' => $instrument,
            'calculated' => ['summary' => $report['summary'], 'coverage' => $report['coverage'], 'adherence' => $report['adherence'], 'sessions' => $report['sessions']->toArray(), 'setups' => $report['setups']->toArray()],
            'shared_context' => $context->map(fn ($row): array => ['trading_date' => $row->trading_date, 'dxy' => $row->dxy_direction, 'us_10y' => $row->treasury_direction])->all(),
            'premarket' => $premarkets->map(fn (GoldPremarket $record): array => [
                'instrument' => $record->instrument, 'trading_date' => $record->trading_date, 'decision' => $record->decision,
                'bias' => $record->bias, 'xauusd' => $record->xauusd_direction, 'xagusd' => $record->xagusd_direction,
                'support' => $record->support_price, 'resistance' => $record->resistance_price,
                'max_daily_loss' => $record->max_daily_loss, 'max_lots' => $record->max_lots,
                'events' => $clip($record->events_notes), 'notes' => $clip($record->plan_notes),
            ])->all(),
            'plans' => $plans->map(fn (GoldTradingPlan $plan): array => [
                'instrument' => $plan->instrument, 'trading_date' => $plan->trading_date,
                'setups' => $plan->setups->map(fn ($setup): array => [
                    'key' => $setup->key, 'side' => $setup->side, 'trigger' => $clip($setup->trigger), 'entry_price' => $setup->entry_price,
                    'stop_price' => $setup->stop_price, 'target_price' => $setup->target_price, 'lots' => $setup->lots,
                    'expected_profit' => $setup->expected_profit, 'notes' => $clip($setup->notes),
                ])->all(),
            ])->all(),
            'postmarket' => $postmarkets->map(fn (GoldPostmarket $record): array => [
                'instrument' => $record->instrument, 'trading_date' => $record->trading_date, 'activity' => $record->activity,
                'no_trade_reason' => $record->no_trade_reason, 'adherence' => $record->adherence, 'rating' => $record->rating,
                'notes' => $clip($record->review_notes), 'next_improvement' => $clip($record->next_improvement),
            ])->all(),
            'manual_reflections' => $reflections->map(fn (GoldWeeklyReview $record): array => [
                'instrument' => $record->instrument, 'went_well' => $clip($record->went_well),
                'to_improve' => $clip($record->to_improve), 'next_action' => $clip($record->next_action),
            ])->all(),
            'trades' => $shownTrades->map(fn (GoldJournalTrade $trade): array => [
                'instrument' => $trade->instrument, 'trading_date' => $trade->trading_date, 'trade_key' => $trade->key,
                'contract' => $trade->contract, 'side' => $trade->side, 'trade_type' => $trade->trade_type,
                'session' => $trade->session, 'entry_at' => $trade->entry_at?->setTimezone('Asia/Kolkata')->format('Y-m-d\TH:i'),
                'exit_at' => $trade->exit_at?->setTimezone('Asia/Kolkata')->format('Y-m-d\TH:i'),
                'planned_setup' => $trade->planned_setup === null ? null : [
                    'key' => $trade->planned_setup['key'] ?? null, 'side' => $trade->planned_setup['side'] ?? null,
                    'trigger' => $clip($trade->planned_setup['trigger'] ?? null),
                    'stop_price' => $trade->planned_setup['stop_price'] ?? null,
                    'target_price' => $trade->planned_setup['target_price'] ?? null,
                    'notes' => $clip($trade->planned_setup['notes'] ?? null),
                ], 'adherence' => $trade->adherence,
                'net_pnl' => $trade->exit_at === null ? null : $trade->net_pnl, 'notes' => $clip($trade->notes),
            ])->all(),
            'omitted_trade_count' => max(0, $trades->count() - $shownTrades->count()),
        ];
        $versions = [
            'trades' => $trades->map(fn ($record): array => [$record->id, $record->updated_at?->toISOString()])->all(),
            'premarket' => $premarkets->map(fn ($record): array => [$record->id, $record->updated_at?->toISOString()])->all(),
            'plans' => $plans->map(fn ($record): array => [$record->id, $record->updated_at?->toISOString()])->all(),
            'postmarket' => $postmarkets->map(fn ($record): array => [$record->id, $record->updated_at?->toISOString()])->all(),
            'reflections' => $reflections->map(fn ($record): array => [$record->id, $record->updated_at?->toISOString()])->all(),
            'context' => $context->map(fn ($record): array => [$record->trading_date, $record->updated_at])->all(),
        ];
        $days = collect($data['premarket'])->concat($data['plans'])->concat($data['postmarket'])->concat($data['trades'])
            ->map(fn (array $record): array => ['instrument' => $record['instrument'], 'trading_date' => $record['trading_date']])
            ->unique(fn (array $record): string => $record['instrument'].':'.$record['trading_date'])->values()->all();

        return ['data' => $data, 'evidence_days' => $days,
            'hash' => hash('sha256', json_encode([$data, $versions], JSON_THROW_ON_ERROR)),
            'summary' => ['trade_count' => $trades->count(), 'shown_trade_count' => $shownTrades->count(), 'premarket_count' => $premarkets->count(),
                'plan_count' => $plans->count(), 'postmarket_count' => $postmarkets->count(), 'trimmed_note_count' => $trimmed,
                'omitted_trade_count' => $data['omitted_trade_count']]];
    }

    private static function query(string $model, int $owner, string $instrument): Builder
    {
        $query = $model::withoutGlobalScope('instrument')->where('user_id', $owner);

        return $instrument === 'all' ? $query : $query->where('instrument', $instrument);
    }
}
