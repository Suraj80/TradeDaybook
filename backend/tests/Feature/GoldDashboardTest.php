<?php

namespace Tests\Feature;

use App\Models\GoldJournalTrade;
use App\Models\GoldPostmarket;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GoldDashboardTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['sanctum.stateful' => ['localhost:5173']]);
        $this->withHeader('Origin', 'http://localhost:5173');
    }

    public function test_dashboard_is_private_and_an_empty_account_has_no_invented_results(): void
    {
        $this->getJson('/api/gold-dashboard/2026-12-15')->assertUnauthorized();
        $this->actingAs(User::factory()->create());
        $this->getJson('/api/gold-dashboard/2026-12-15')->assertOk()->assertJsonPath('data.week_start', '2026-12-14')->assertJsonPath('data.week_end', '2026-12-20')->assertJsonPath('data.summary.net_pnl', null)->assertJsonPath('data.summary.trade_count', 0)->assertJsonPath('data.summary.win_rate', null)->assertJsonPath('data.adherence.rate', null)->assertJsonPath('data.instruments', [])->assertJsonPath('data.recent_trades', [])->assertJsonPath('data.comparison.delta', null)->assertJsonCount(7, 'data.days');
        $this->assertDatabaseCount('gold_journal_trades', 0);
        $this->assertDatabaseCount('gold_postmarkets', 0);
    }

    public function test_dashboard_uses_real_journal_results_excluding_open_deleted_foreign_and_legacy_totals(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        GoldJournalTrade::factory()->create(['user_id' => $user->id, 'exit_at' => '2026-12-15 05:00:00', 'net_pnl' => '100.10', 'setup_key' => (string) Str::uuid(), 'planned_setup' => ['trigger' => 'Breakout'], 'adherence' => 'Followed']);
        foreach (['-20.20', '0.00', null] as $net) {
            GoldJournalTrade::factory()->create(['user_id' => $user->id, 'exit_at' => '2026-12-15 05:00:00', 'net_pnl' => $net]);
        }
        $open = GoldJournalTrade::factory()->create(['user_id' => $user->id, 'trade_type' => 'Swing']);
        $deleted = GoldJournalTrade::factory()->create(['user_id' => $user->id, 'exit_at' => '2026-12-15 05:00:00', 'net_pnl' => '999.00']);
        $deleted->delete();
        GoldJournalTrade::factory()->create(['exit_at' => '2026-12-15 05:00:00', 'net_pnl' => '999.00']);
        GoldJournalTrade::factory()->create(['user_id' => $user->id, 'trading_date' => '2026-12-08', 'exit_at' => '2026-12-08 05:00:00', 'net_pnl' => '40.10']);
        GoldPostmarket::factory()->create(['user_id' => $user->id, 'trading_date' => '2026-12-16', 'activity' => 'Traded', 'net_pnl' => 1000]);
        $this->getJson('/api/gold-dashboard/2026-12-15')->assertOk()->assertJsonPath('data.summary.net_pnl', '79.90')->assertJsonPath('data.summary.trade_count', 5)->assertJsonPath('data.summary.closed_count', 4)->assertJsonPath('data.summary.open_count', 1)->assertJsonPath('data.summary.win_rate', 33.3)->assertJsonPath('data.summary.provisional', true)->assertJsonPath('data.comparison.delta', '39.80')->assertJsonPath('data.comparison.provisional', true)->assertJsonPath('data.adherence.rate', 100)->assertJsonPath('data.instruments.0.name', 'Gold Petal')->assertJsonCount(1, 'data.instruments')->assertJsonPath('data.recent_trades.0.key', $open->key)->assertJsonPath('data.recent_trades.0.net_pnl', null)->assertJsonPath('data.recent_trades.0.trade_type', 'Swing')->assertJsonPath('data.days.1.summary.net_pnl', '79.90');
    }

    public function test_dashboard_refresh_reflects_trade_edits_and_deletions(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $trade = GoldJournalTrade::factory()->create(['user_id' => $user->id, 'exit_at' => '2026-12-15 05:00:00', 'net_pnl' => '10.00']);
        $this->getJson('/api/gold-dashboard/2026-12-15')->assertJsonPath('data.summary.net_pnl', '10.00');
        $trade->update(['net_pnl' => '-10.00']);
        $this->getJson('/api/gold-dashboard/2026-12-15')->assertJsonPath('data.summary.net_pnl', '-10.00');
        $trade->delete();
        $this->getJson('/api/gold-dashboard/2026-12-15')->assertJsonPath('data.summary.trade_count', 0)->assertJsonPath('data.recent_trades', []);
    }

    public function test_dashboard_week_boundaries_and_recent_trades_are_deterministic(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $newest = null;
        foreach (range(0, 5) as $hour) {
            $newest = GoldJournalTrade::factory()->create(['user_id' => $user->id, 'trading_date' => '2027-01-01', 'entry_at' => '2027-01-01 '.str_pad((string) ($hour + 4), 2, '0', STR_PAD_LEFT).':30:00']);
        }
        GoldJournalTrade::factory()->create(['user_id' => $user->id, 'trading_date' => '2026-12-27']);
        $this->getJson('/api/gold-dashboard/2027-01-01')->assertOk()->assertJsonPath('data.week_start', '2026-12-28')->assertJsonPath('data.week_end', '2027-01-03')->assertJsonCount(5, 'data.recent_trades')->assertJsonPath('data.recent_trades.0.key', $newest->key)->assertJsonPath('data.summary.trade_count', 6);
    }

    #[DataProvider('comparisons')]
    public function test_comparison_uses_signed_decimal_difference(string $previous, string $current, string $delta): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        GoldJournalTrade::factory()->create(['user_id' => $user->id, 'trading_date' => '2026-12-08', 'exit_at' => '2026-12-08 05:00:00', 'net_pnl' => $previous]);
        GoldJournalTrade::factory()->create(['user_id' => $user->id, 'exit_at' => '2026-12-15 05:00:00', 'net_pnl' => $current]);
        $this->getJson('/api/gold-dashboard/2026-12-15')->assertOk()->assertJsonPath('data.comparison.delta', $delta);
    }

    public static function comparisons(): array
    {
        return [['0.00', '10.00', '10.00'], ['-50.00', '-20.00', '30.00'], ['25.00', '-15.00', '-40.00']];
    }

    public function test_invalid_dashboard_date_is_rejected(): void
    {
        $this->actingAs(User::factory()->create());
        $this->getJson('/api/gold-dashboard/2026-02-30')->assertUnprocessable()->assertJsonValidationErrors('date');
    }
}
