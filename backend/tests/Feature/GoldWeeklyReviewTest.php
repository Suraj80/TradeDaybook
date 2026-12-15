<?php

namespace Tests\Feature;

use App\Models\GoldJournalTrade;
use App\Models\GoldPostmarket;
use App\Models\GoldPremarket;
use App\Models\GoldWeeklyReview;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GoldWeeklyReviewTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['sanctum.stateful' => ['localhost:5173']]);
        $this->withHeader('Origin', 'http://localhost:5173');
    }

    public function test_weekly_review_requires_authentication_and_empty_reads_do_not_create_records(): void
    {
        $this->getJson('/api/gold-weekly-review/2026-12-14')->assertUnauthorized();
        $this->getJson('/api/gold-weekly-review/2026-12-14/report')->assertUnauthorized();
        $this->putJson('/api/gold-weekly-review/2026-12-14', ['revision' => 0])->assertUnauthorized();
        $this->actingAs(User::factory()->create());
        $this->getJson('/api/gold-weekly-review/2026-12-14')->assertOk()->assertJsonPath('data.saved_at', null);
        $this->getJson('/api/gold-weekly-review/2026-12-14/report')->assertOk()->assertJsonCount(7, 'data.days')->assertJsonPath('data.week_end', '2026-12-20')->assertJsonPath('data.summary.net_pnl', null)->assertJsonPath('data.adherence.rate', null)->assertJsonPath('data.coverage.no_trade_days', 0);
        $this->assertDatabaseCount('gold_weekly_reviews', 0);
        $this->assertDatabaseCount('gold_journal_trades', 0);
    }

    public function test_reflection_is_saved_once_scoped_and_protected_against_stale_updates(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $url = '/api/gold-weekly-review/2026-12-14';
        $this->putJson($url, ['revision' => 0, 'went_well' => 'Waited for confirmation', 'next_action' => 'Use predefined stops', 'user_id' => 999])->assertCreated()->assertJsonPath('data.revision', 1);
        $this->putJson($url, ['revision' => 0, 'went_well' => 'Stale'])->assertUnprocessable()->assertJsonValidationErrors('revision');
        $this->putJson($url, ['revision' => 1, 'next_action' => 'One trade at a time'])->assertOk()->assertJsonPath('data.revision', 2);
        $this->getJson($url)->assertOk()->assertJsonPath('data.next_action', 'One trade at a time');
        $this->getJson('/api/gold-weekly-review/2026-12-21')->assertJsonPath('data.saved_at', null);
        $this->actingAs(User::factory()->create());
        $this->getJson($url)->assertJsonPath('data.saved_at', null);
        $this->assertDatabaseHas('gold_weekly_reviews', ['user_id' => $user->id, 'revision' => 2, 'next_action' => 'One trade at a time']);
        $this->assertDatabaseCount('gold_weekly_reviews', 1);
    }

    public function test_report_totals_use_journal_net_and_explicit_dates_across_year_boundaries(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        foreach (['100.10', '-20.20', '0.00', null] as $net) {
            GoldJournalTrade::factory()->create(['user_id' => $user->id, 'trading_date' => '2026-12-28', 'exit_at' => '2026-12-28 06:00:00', 'net_pnl' => $net]);
        }
        GoldJournalTrade::factory()->create(['user_id' => $user->id, 'trading_date' => '2027-01-03', 'exit_at' => '2027-01-04 04:00:00', 'net_pnl' => '10.00']);
        GoldJournalTrade::factory()->create(['user_id' => $user->id, 'trading_date' => '2027-01-01']);
        foreach (['2026-12-27', '2027-01-04'] as $date) {
            GoldJournalTrade::factory()->create(['user_id' => $user->id, 'trading_date' => $date, 'exit_at' => $date.' 06:00:00', 'net_pnl' => '999.00']);
        }
        GoldPostmarket::factory()->create(['user_id' => $user->id, 'trading_date' => '2026-12-29', 'activity' => 'Traded', 'net_pnl' => '500.00']);
        $this->getJson('/api/gold-weekly-review/2026-12-28/report')->assertOk()->assertJsonPath('data.week_end', '2027-01-03')
            ->assertJsonPath('data.summary.trade_count', 6)->assertJsonPath('data.summary.open_count', 1)->assertJsonPath('data.summary.net_pnl', '89.90')->assertJsonPath('data.summary.win_rate', 50)
            ->assertJsonPath('data.summary.breakeven', 1)->assertJsonPath('data.summary.provisional', true)->assertJsonPath('data.summary.pending_count', 1)
            ->assertJsonPath('data.days.1.manual_daily_pnl', '500.00')->assertJsonCount(6, 'data.trades');
    }

    public function test_adherence_denominator_excludes_unplanned_and_unrated_trades(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        foreach (['Followed', 'Partially followed', 'Broke plan', null] as $adherence) {
            GoldJournalTrade::factory()->create(['user_id' => $user->id, 'setup_key' => (string) Str::uuid(), 'planned_setup' => ['trigger' => 'Breakout'], 'adherence' => $adherence]);
        }
        GoldJournalTrade::factory()->create(['user_id' => $user->id, 'adherence' => 'Followed', 'playbook_key' => (string) Str::uuid(), 'playbook_setup' => ['name' => 'Retest']]);
        $this->getJson('/api/gold-weekly-review/2026-12-14/report')->assertOk()->assertJsonPath('data.adherence.counts.Followed', 1)->assertJsonPath('data.adherence.counts.Unplanned', 1)->assertJsonPath('data.adherence.counts.Unrated', 1)->assertJsonPath('data.adherence.rated_count', 3)->assertJsonPath('data.adherence.rate', 33.3);
    }

    public function test_filters_and_group_results_trace_to_matching_trades(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $playbookKey = (string) Str::uuid();
        $match = GoldJournalTrade::factory()->create(['user_id' => $user->id, 'session' => 'Morning', 'setup_key' => (string) Str::uuid(), 'planned_setup' => ['trigger' => 'Retest'], 'adherence' => 'Followed', 'playbook_key' => $playbookKey, 'playbook_setup' => ['name' => 'Original Retest'], 'exit_at' => '2026-12-15 06:00:00', 'net_pnl' => '25.25']);
        GoldJournalTrade::factory()->create(['user_id' => $user->id, 'session' => 'US open', 'playbook_key' => $playbookKey, 'playbook_setup' => ['name' => 'Later name'], 'exit_at' => '2026-12-15 15:00:00', 'net_pnl' => '-5.00']);
        GoldPostmarket::factory()->create(['user_id' => $user->id, 'trading_date' => '2026-12-16', 'activity' => 'No trade']);
        $query = http_build_query(['session' => 'Morning', 'adherence' => 'Followed', 'setup' => 'playbook:'.$playbookKey]);
        $this->getJson('/api/gold-weekly-review/2026-12-14/report?'.$query)->assertOk()->assertJsonPath('data.summary.net_pnl', '25.25')->assertJsonPath('data.sessions.0.summary.trade_count', 1)->assertJsonPath('data.setups.0.label', 'Original Retest')->assertJsonPath('data.adherence_results.0.label', 'Followed')->assertJsonPath('data.trades.0.key', $match->key)->assertJsonCount(1, 'data.trades')->assertJsonPath('data.coverage.no_trade_days', 1);
        $this->getJson('/api/gold-weekly-review/2026-12-14/report?session=Europe%20open')->assertOk()->assertJsonPath('data.summary.trade_count', 0)->assertJsonPath('data.summary.net_pnl', null)->assertJsonPath('data.coverage.no_trade_days', 1);
    }

    public function test_review_coverage_and_reports_do_not_expose_other_users_records(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        GoldJournalTrade::factory()->create(['exit_at' => '2026-12-15 05:00:00', 'net_pnl' => '999.00']);
        GoldPostmarket::factory()->create(['trading_date' => '2026-12-15', 'activity' => 'No trade']);
        GoldWeeklyReview::factory()->create(['next_action' => 'Private notes']);
        GoldPremarket::factory()->create(['user_id' => $user->id, 'trading_date' => '2026-12-14']);
        GoldPostmarket::factory()->create(['user_id' => $user->id, 'trading_date' => '2026-12-16', 'activity' => 'No trade']);
        $this->getJson('/api/gold-weekly-review/2026-12-14/report')->assertOk()->assertJsonPath('data.summary.trade_count', 0)->assertJsonPath('data.coverage.reviewed_days', 1)->assertJsonPath('data.coverage.no_trade_days', 1)->assertJsonPath('data.days.0.status', 'Planned')->assertJsonPath('data.days.2.status', 'No trade')->assertJsonPath('data.trades', []);
        $this->getJson('/api/gold-weekly-review/2026-12-14')->assertJsonPath('data.saved_at', null);
    }

    public function test_trade_edits_update_weekly_results_without_changing_reflection(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        GoldWeeklyReview::factory()->create(['user_id' => $user->id, 'next_action' => 'Wait for confirmation']);
        $trade = GoldJournalTrade::factory()->create(['user_id' => $user->id, 'exit_at' => '2026-12-15 06:00:00', 'net_pnl' => '10.00']);
        $this->getJson('/api/gold-weekly-review/2026-12-14/report')->assertJsonPath('data.summary.net_pnl', '10.00');
        $trade->update(['net_pnl' => '-10.00']);
        $this->getJson('/api/gold-weekly-review/2026-12-14/report')->assertJsonPath('data.summary.net_pnl', '-10.00');
        $this->getJson('/api/gold-weekly-review/2026-12-14')->assertJsonPath('data.next_action', 'Wait for confirmation');
    }

    #[DataProvider('invalidRequests')]
    public function test_invalid_weeks_and_filters_are_rejected(string $path, string $field): void
    {
        $this->actingAs(User::factory()->create());
        $this->getJson('/api/gold-weekly-review/'.$path)->assertUnprocessable()->assertJsonValidationErrors($field);
    }

    public static function invalidRequests(): array
    {
        return [['2026-12-15/report', 'week_start'], ['2026-02-30', 'week_start'], ['garbage/report', 'week_start'], ['2026-12-14/report?session=Night', 'session'], ['2026-12-14/report?setup=foreign', 'setup'], ['2026-12-14/report?adherence=Excellent', 'adherence']];
    }

    public function test_reflection_validates_text_length_and_revision(): void
    {
        $this->actingAs(User::factory()->create());
        $this->putJson('/api/gold-weekly-review/2026-12-14', ['revision' => -1, 'next_action' => str_repeat('x', 5001)])->assertUnprocessable()->assertJsonValidationErrors(['revision', 'next_action']);
        $this->assertDatabaseCount('gold_weekly_reviews', 0);
    }
}
