<?php

namespace Tests\Feature;

use App\Models\GoldJournalTrade;
use App\Models\GoldPostmarket;
use App\Models\GoldPremarket;
use App\Models\GoldTradingPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GoldCalendarTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['sanctum.stateful' => ['localhost:5173']]);
        $this->withHeader('Origin', 'http://localhost:5173');
    }

    public function test_calendar_requires_authentication_and_empty_month_is_read_only(): void
    {
        $this->getJson('/api/gold-calendar/2026-12')->assertUnauthorized();
        $this->actingAs(User::factory()->create());
        $this->getJson('/api/gold-calendar/2026-12')->assertOk()->assertJsonPath('data.days', [])->assertJsonPath('data.summary.net_pnl', null)->assertJsonPath('data.summary.recorded_trades', 0);
        $this->assertDatabaseCount('gold_journal_trades', 0);
        $this->assertDatabaseCount('gold_premarkets', 0);
        $this->assertDatabaseCount('gold_trading_plans', 0);
        $this->assertDatabaseCount('gold_postmarkets', 0);
    }

    public function test_calendar_combines_preparation_trades_and_reviews_without_double_counting_results(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        GoldPremarket::factory()->create(['user_id' => $user->id, 'trading_date' => '2026-12-01']);
        GoldTradingPlan::factory()->create(['user_id' => $user->id, 'trading_date' => '2026-12-01']);
        GoldJournalTrade::factory()->create(['user_id' => $user->id, 'trading_date' => '2026-12-02', 'exit_at' => '2026-12-02 10:00:00', 'net_pnl' => '100.10']);
        GoldJournalTrade::factory()->create(['user_id' => $user->id, 'trading_date' => '2026-12-02', 'exit_at' => '2026-12-02 11:00:00', 'net_pnl' => '-20.20']);
        GoldPostmarket::factory()->create(['user_id' => $user->id, 'trading_date' => '2026-12-02', 'activity' => 'Traded', 'net_pnl' => '999.00']);
        GoldPostmarket::factory()->create(['user_id' => $user->id, 'trading_date' => '2026-12-03', 'activity' => 'No trade']);
        GoldPostmarket::factory()->create(['user_id' => $user->id, 'trading_date' => '2026-12-04', 'activity' => 'Traded', 'net_pnl' => '10.11']);
        GoldJournalTrade::factory()->create(['user_id' => $user->id, 'trading_date' => '2026-12-05']);
        $this->getJson('/api/gold-calendar/2026-12')->assertOk()->assertJsonCount(5, 'data.days')
            ->assertJsonPath('data.days.0.status', 'Planned')->assertJsonPath('data.days.0.trade_count', 0)
            ->assertJsonPath('data.days.1.statuses', ['Traded', 'Reviewed'])->assertJsonPath('data.days.1.net_pnl', '79.90')->assertJsonPath('data.days.1.trade_count', 2)
            ->assertJsonPath('data.days.2.status', 'No trade')->assertJsonPath('data.days.2.trade_count', 0)
            ->assertJsonPath('data.days.3.pnl_source', 'manual')->assertJsonPath('data.days.3.trade_count', 0)
            ->assertJsonPath('data.days.4.status', 'Traded')->assertJsonPath('data.days.4.net_pnl', null)->assertJsonPath('data.days.4.open_count', 1)
            ->assertJsonPath('data.summary.net_pnl', '90.01')->assertJsonPath('data.summary.recorded_trades', 3)->assertJsonPath('data.summary.reviewed_days', 3)->assertJsonPath('data.summary.no_trade_days', 1);
    }

    public function test_calendar_uses_the_explicit_date_and_excludes_other_owners_and_months(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        GoldJournalTrade::factory()->create(['user_id' => $user->id, 'trading_date' => '2026-12-31', 'exit_at' => '2027-01-01 04:00:00', 'net_pnl' => '0.00']);
        GoldJournalTrade::factory()->create(['user_id' => $user->id, 'trading_date' => '2027-01-01', 'exit_at' => '2027-01-01 05:00:00', 'net_pnl' => '500.00']);
        GoldJournalTrade::factory()->create(['trading_date' => '2026-12-15', 'exit_at' => '2026-12-15 05:00:00', 'net_pnl' => '999.00']);
        GoldPremarket::factory()->create(['trading_date' => '2026-12-15']);
        GoldTradingPlan::factory()->create(['trading_date' => '2026-12-15']);
        GoldPostmarket::factory()->create(['trading_date' => '2026-12-15', 'net_pnl' => '999.00']);
        $this->getJson('/api/gold-calendar/2026-12')->assertOk()->assertJsonCount(1, 'data.days')->assertJsonPath('data.days.0.trading_date', '2026-12-31')->assertJsonPath('data.summary.net_pnl', '0.00')->assertJsonPath('data.summary.recorded_trades', 1);
        $this->getJson('/api/gold-calendar/2027-01')->assertOk()->assertJsonCount(1, 'data.days')->assertJsonPath('data.summary.net_pnl', '500.00');
    }

    public function test_calendar_marks_missing_results_and_does_not_call_a_logged_trade_a_no_trade_day(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        GoldPostmarket::factory()->create(['user_id' => $user->id, 'trading_date' => '2026-12-15', 'activity' => 'No trade', 'net_pnl' => 500]);
        GoldJournalTrade::factory()->create(['user_id' => $user->id, 'exit_at' => '2026-12-15 10:00:00', 'net_pnl' => '50.00']);
        GoldJournalTrade::factory()->create(['user_id' => $user->id, 'exit_at' => '2026-12-15 11:00:00']);
        $this->getJson('/api/gold-calendar/2026-12')->assertOk()->assertJsonPath('data.days.0.status', 'Reviewed')->assertJsonPath('data.days.0.provisional', true)->assertJsonPath('data.days.0.pending_count', 1)->assertJsonPath('data.days.0.net_pnl', '50.00')->assertJsonPath('data.summary.incomplete_days', 1)->assertJsonPath('data.summary.no_trade_days', 0);
    }

    #[DataProvider('invalidMonths')]
    public function test_invalid_month_is_rejected(string $month): void
    {
        $this->actingAs(User::factory()->create());
        $this->getJson('/api/gold-calendar/'.$month)->assertUnprocessable()->assertJsonValidationErrors('month');
    }

    public static function invalidMonths(): array
    {
        return [['2026-13'], ['2026-2'], ['2026-02-01'], ['garbage']];
    }
}
