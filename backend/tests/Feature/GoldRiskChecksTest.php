<?php

namespace Tests\Feature;

use App\Models\GoldJournalTrade;
use App\Models\GoldPostmarket;
use App\Models\GoldPremarket;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GoldRiskChecksTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['sanctum.stateful' => ['localhost:5173']]);
        $this->withHeader('Origin', 'http://localhost:5173');
    }

    #[DataProvider('lossResults')]
    public function test_daily_loss_status_uses_exact_decimal_net_results(string $limit, string $net, string $status): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        GoldPremarket::factory()->create(['user_id' => $user->id, 'trading_date' => '2026-12-15', 'max_daily_loss' => $limit]);
        GoldJournalTrade::factory()->create(['user_id' => $user->id, 'exit_at' => '2026-12-15 06:00:00', 'net_pnl' => $net]);
        $this->getJson('/api/gold-journal/2026-12-15')->assertOk()->assertJsonPath('data.risk.loss_status', $status)->assertJsonPath('data.risk.net_pnl', $net)->assertJsonPath('data.risk.loss_limit', $limit);
        $this->getJson('/api/gold-postmarket/2026-12-15')->assertOk()->assertJsonPath('data.risk.loss_status', $status);
    }

    public static function lossResults(): array
    {
        return [
            'profit' => ['100.10', '20.00', 'Within limits'],
            'breakeven' => ['100.10', '0.00', 'Within limits'],
            'below loss limit' => ['100.10', '-100.09', 'Within limits'],
            'at loss limit' => ['100.10', '-100.10', 'Limit reached'],
            'above loss limit' => ['100.10', '-100.11', 'Limit exceeded'],
            'explicit zero limit' => ['0.00', '0.00', 'Limit reached'],
        ];
    }

    public function test_lot_check_is_per_trade_and_includes_open_positions(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        GoldPremarket::factory()->create(['user_id' => $user->id, 'trading_date' => '2026-12-15', 'max_lots' => 2]);
        GoldJournalTrade::factory()->count(2)->create(['user_id' => $user->id, 'lots' => 2]);
        $this->getJson('/api/gold-journal/2026-12-15')->assertOk()->assertJsonPath('data.risk.lot_status', 'Within limits')->assertJsonPath('data.risk.largest_trade_lots', 2);
        $oversized = GoldJournalTrade::factory()->create(['user_id' => $user->id, 'lots' => 3]);
        $this->getJson('/api/gold-journal/2026-12-15')->assertOk()->assertJsonPath('data.risk.lot_status', 'Limit exceeded')->assertJsonPath('data.risk.exceeded_trade_keys', [$oversized->key])->assertJsonPath('data.risk.open_count', 3)->assertJsonPath('data.risk.net_pnl', '0.00');
    }

    public function test_missing_closed_results_do_not_appear_within_limits(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        GoldPremarket::factory()->create(['user_id' => $user->id, 'trading_date' => '2026-12-15', 'max_daily_loss' => 100]);
        GoldJournalTrade::factory()->create(['user_id' => $user->id, 'exit_at' => '2026-12-15 06:00:00']);
        $this->getJson('/api/gold-journal/2026-12-15')->assertOk()->assertJsonPath('data.risk.loss_status', 'Incomplete result')->assertJsonPath('data.risk.incomplete', true)->assertJsonPath('data.risk.net_pnl', null)->assertJsonPath('data.risk.pending_count', 1);
        GoldJournalTrade::factory()->create(['user_id' => $user->id, 'exit_at' => '2026-12-15 07:00:00', 'net_pnl' => '-120.00']);
        $this->getJson('/api/gold-postmarket/2026-12-15')->assertOk()->assertJsonPath('data.risk.loss_status', 'Limit exceeded')->assertJsonPath('data.risk.incomplete', true)->assertJsonPath('data.risk.net_pnl', '-120.00');
    }

    public function test_missing_limits_are_distinct_from_zero_and_scoped_to_the_owner_and_date(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        GoldPremarket::factory()->create(['trading_date' => '2026-12-15', 'max_daily_loss' => 1, 'max_lots' => 1]);
        GoldPremarket::factory()->create(['user_id' => $user->id, 'trading_date' => '2026-12-14', 'max_daily_loss' => 1, 'max_lots' => 1]);
        GoldJournalTrade::factory()->create(['exit_at' => '2026-12-15 06:00:00', 'net_pnl' => -1000, 'lots' => 100]);
        $this->getJson('/api/gold-journal/2026-12-15')->assertOk()->assertJsonPath('data.risk.loss_status', 'Limit not set')->assertJsonPath('data.risk.lot_status', 'Limit not set')->assertJsonPath('data.risk.loss_limit', null)->assertJsonPath('data.risk.max_lots', null)->assertJsonPath('data.risk.trade_count', 0);
    }

    public function test_manual_daily_result_is_checked_only_when_there_are_no_journal_trades(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        GoldPremarket::factory()->create(['user_id' => $user->id, 'trading_date' => '2026-12-15', 'max_daily_loss' => 100, 'max_lots' => 2]);
        GoldPostmarket::factory()->create(['user_id' => $user->id, 'trading_date' => '2026-12-15', 'activity' => 'Traded', 'net_pnl' => '-101.00']);
        $this->getJson('/api/gold-postmarket/2026-12-15')->assertOk()->assertJsonPath('data.risk.loss_status', 'Limit exceeded')->assertJsonPath('data.risk.pnl_source', 'manual')->assertJsonPath('data.risk.lot_status', 'No recorded trades');
        GoldJournalTrade::factory()->create(['user_id' => $user->id]);
        $this->getJson('/api/gold-postmarket/2026-12-15')->assertOk()->assertJsonPath('data.risk.loss_status', 'Within limits')->assertJsonPath('data.risk.net_pnl', '0.00')->assertJsonPath('data.risk.pnl_source', 'journal');
    }

    public function test_manual_review_without_result_is_incomplete_but_an_empty_day_is_not(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        GoldPremarket::factory()->create(['user_id' => $user->id, 'trading_date' => '2026-12-15', 'max_daily_loss' => 100]);
        $this->getJson('/api/gold-journal/2026-12-15')->assertOk()->assertJsonPath('data.risk.loss_status', 'Within limits')->assertJsonPath('data.risk.incomplete', false);
        GoldPostmarket::factory()->create(['user_id' => $user->id, 'trading_date' => '2026-12-15', 'activity' => 'Traded']);
        $this->getJson('/api/gold-postmarket/2026-12-15')->assertOk()->assertJsonPath('data.risk.loss_status', 'Incomplete result')->assertJsonPath('data.risk.incomplete', true);
    }

    public function test_risk_breaches_are_warnings_and_edits_recalculate_results(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-15T18:00:00+05:30'));
        $user = User::factory()->create();
        $this->actingAs($user);
        GoldPremarket::factory()->create(['user_id' => $user->id, 'trading_date' => '2026-12-15', 'max_daily_loss' => 100, 'max_lots' => 2]);
        $key = (string) Str::uuid();
        $url = '/api/gold-journal/2026-12-15/trades/'.$key;
        $payload = ['revision' => 0, 'contract' => 'Gold Petal Dec 2026', 'side' => 'Buy', 'entry_at' => '2026-12-15T10:00', 'entry_price' => 14000, 'exit_at' => '2026-12-15T11:00', 'exit_price' => 13900, 'lots' => 3, 'net_pnl' => '-150.00'];
        $this->putJson($url, $payload)->assertCreated()->assertJsonPath('risk.loss_status', 'Limit exceeded')->assertJsonPath('risk.exceeded_trade_keys', [$key]);
        $this->assertDatabaseHas('gold_journal_trades', ['key' => $key, 'lots' => 3, 'net_pnl' => -150]);
        $this->putJson($url, array_replace($payload, ['revision' => 1, 'lots' => 2, 'net_pnl' => '-50.00']))->assertOk()->assertJsonPath('risk.loss_status', 'Within limits')->assertJsonPath('risk.lot_status', 'Within limits');
        $this->getJson('/api/gold-postmarket/2026-12-15')->assertOk()->assertJsonPath('data.risk.net_pnl', '-50.00');
        $this->putJson('/api/gold-premarket/2026-12-15', ['max_daily_loss' => 25, 'max_lots' => 1])->assertOk();
        $this->getJson($url)->assertOk()->assertJsonPath('risk.loss_status', 'Limit exceeded')->assertJsonPath('risk.lot_status', 'Limit exceeded');
    }
}
