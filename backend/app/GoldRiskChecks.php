<?php

namespace App;

use App\Models\GoldJournalTrade;
use App\Models\GoldPostmarket;
use App\Models\GoldPremarket;
use Brick\Math\BigDecimal;
use Illuminate\Support\Collection;

class GoldRiskChecks
{
    public static function forDay(int $userId, string $date, ?Collection $trades = null, ?GoldPostmarket $review = null): array
    {
        $limits = GoldPremarket::query()->where('user_id', $userId)->where('trading_date', $date)->first(['max_daily_loss', 'max_lots']);
        $trades ??= GoldJournalTrade::query()->where('user_id', $userId)->where('trading_date', $date)->get();
        $summary = GoldJournalSummary::fromTrades($trades);
        $hasTrades = $summary['trade_count'] > 0;
        if (! $hasTrades) {
            $review ??= GoldPostmarket::query()->where('user_id', $userId)->where('trading_date', $date)->first();
        }
        $incomplete = $hasTrades ? $summary['provisional'] : ($review?->activity === 'Traded' && $review->net_pnl === null);
        $net = $hasTrades ? ($summary['net_pnl'] ?? ($summary['closed_count'] === 0 ? '0.00' : null)) : ($review?->net_pnl ?? ($incomplete ? null : '0.00'));
        $lossStatus = 'Limit not set';
        if ($limits?->max_daily_loss !== null) {
            $comparison = $net === null ? null : BigDecimal::of($net)->compareTo(BigDecimal::of($limits->max_daily_loss)->negated());
            $lossStatus = match (true) {
                $comparison !== null && $comparison < 0 => 'Limit exceeded',
                $comparison === 0 => 'Limit reached',
                $incomplete => 'Incomplete result',
                default => 'Within limits',
            };
        }
        $exceeded = $limits?->max_lots === null ? collect() : $trades->filter(fn (GoldJournalTrade $trade): bool => $trade->lots > $limits->max_lots);

        return ['loss_limit' => $limits?->max_daily_loss, 'max_lots' => $limits?->max_lots,
            'net_pnl' => $net, 'pnl_source' => $hasTrades ? 'journal' : ($review?->net_pnl !== null ? 'manual' : 'none'),
            'loss_status' => $lossStatus,
            'lot_status' => $limits?->max_lots === null ? 'Limit not set' : ($exceeded->isNotEmpty() ? 'Limit exceeded' : ($hasTrades ? 'Within limits' : 'No recorded trades')),
            'incomplete' => $incomplete, 'pending_count' => $summary['pending_count'], 'open_count' => $summary['open_count'],
            'trade_count' => $summary['trade_count'], 'largest_trade_lots' => $trades->max('lots'),
            'exceeded_trade_keys' => $exceeded->pluck('key')->values()->all()];
    }
}
