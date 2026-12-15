<?php

namespace App;

use App\Models\GoldJournalTrade;
use Brick\Math\BigDecimal;
use Illuminate\Support\Collection;

class GoldJournalSummary
{
    public static function forDay(int $userId, string $date): array
    {
        return self::fromTrades(GoldJournalTrade::query()->where('user_id', $userId)->where('trading_date', $date)->get());
    }

    public static function fromTrades(Collection $trades): array
    {
        $closed = $trades->filter(fn (GoldJournalTrade $trade): bool => $trade->exit_at !== null);
        $known = $closed->filter(fn (GoldJournalTrade $trade): bool => $trade->net_pnl !== null);
        $net = BigDecimal::of('0.00');
        $wins = 0;
        $losses = 0;
        foreach ($known as $trade) {
            $amount = BigDecimal::of($trade->net_pnl);
            $net = $net->plus($amount);
            $wins += $amount->isPositive() ? 1 : 0;
            $losses += $amount->isNegative() ? 1 : 0;
        }

        return ['trade_count' => $trades->count(), 'closed_count' => $closed->count(), 'open_count' => $trades->count() - $closed->count(), 'known_count' => $known->count(), 'pending_count' => $closed->count() - $known->count(), 'net_pnl' => $known->isEmpty() ? null : (string) $net, 'provisional' => $closed->count() !== $known->count(), 'wins' => $wins, 'losses' => $losses, 'breakeven' => $known->count() - $wins - $losses, 'win_rate' => $known->isEmpty() ? null : round(100 * $wins / $known->count(), 1)];
    }
}
