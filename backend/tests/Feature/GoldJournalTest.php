<?php

namespace Tests\Feature;

use App\Models\GoldAnalysisImage;
use App\Models\GoldJournalTrade;
use App\Models\GoldPostmarket;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GoldJournalTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['sanctum.stateful' => ['localhost:5173']]);
        $this->withHeader('Origin', 'http://localhost:5173');
    }

    private function payload(array $changes = []): array
    {
        return array_replace(['revision' => 0, 'contract' => 'Gold Petal Dec 2026', 'side' => 'Buy', 'entry_at' => '2026-12-15T10:00', 'entry_price' => '14000', 'lots' => 2], $changes);
    }

    public function test_trade_history_is_private_and_filters_both_metals_across_dates(): void
    {
        $this->getJson('/api/gold-trade-history')->assertUnauthorized();
        $owner = User::factory()->create();
        $other = User::factory()->create();
        GoldJournalTrade::factory()->create(['user_id' => $owner->id, 'trading_date' => '2026-12-15', 'instrument' => 'gold_petal', 'contract' => 'Gold Petal Dec', 'trade_type' => 'Intraday', 'session' => 'Morning', 'net_pnl' => '125.00', 'exit_at' => '2026-12-15 06:00:00']);
        $silver = GoldJournalTrade::factory()->create(['user_id' => $owner->id, 'trading_date' => '2026-12-16', 'contract' => 'Silver100 Dec', 'trade_type' => 'Swing', 'session' => 'US open', 'net_pnl' => '-50.00', 'exit_at' => '2026-12-16 11:00:00']);
        DB::table('gold_journal_trades')->where('id', $silver->id)->update(['instrument' => 'silver100']);
        GoldJournalTrade::factory()->create(['user_id' => $other->id, 'trading_date' => '2026-12-17', 'contract' => 'Private trade']);

        $this->actingAs($owner);
        $this->getJson('/api/gold-trade-history?instrument=all')->assertSuccessful()->assertJsonPath('data.pagination.total', 2)->assertJsonPath('data.trades.0.instrument', 'silver100')->assertJsonPath('data.trades.1.instrument', 'gold_petal');
        $this->getJson('/api/gold-trade-history?instrument=silver100&trade_type=Swing&from=2026-12-16&to=2026-12-16')->assertSuccessful()->assertJsonPath('data.pagination.total', 1)->assertJsonPath('data.trades.0.contract', 'Silver100 Dec');
        $this->getJson('/api/gold-trade-history?instrument=gold_petal&session=Morning&search=Petal')->assertSuccessful()->assertJsonPath('data.pagination.total', 1);
        $this->getJson('/api/gold-trade-history?from=2026-12-17&to=2026-12-15')->assertUnprocessable();
    }

    public function test_trade_history_filters_saved_setups_and_plan_adherence_and_excludes_deleted_trades(): void
    {
        $owner = User::factory()->create();
        $setupKey = (string) Str::uuid();
        $linked = GoldJournalTrade::factory()->create(['user_id' => $owner->id, 'setup_key' => $setupKey, 'planned_setup' => ['trigger' => 'Breakout'], 'adherence' => 'Followed']);
        $deleted = GoldJournalTrade::factory()->create(['user_id' => $owner->id, 'contract' => 'Deleted trade']);
        $deleted->delete();
        $this->actingAs($owner);

        $this->getJson('/api/gold-trade-history?adherence=Followed')->assertSuccessful()->assertJsonPath('data.pagination.total', 1)->assertJsonPath('data.trades.0.key', $linked->key);
        $this->getJson('/api/gold-trade-history?setup=plan:2026-12-15:'.$setupKey)->assertSuccessful()->assertJsonPath('data.pagination.total', 1);
        $this->getJson('/api/gold-trade-history?setup=unlinked')->assertSuccessful()->assertJsonPath('data.pagination.total', 0);
        $this->getJson('/api/gold-trade-history?search=Deleted')->assertSuccessful()->assertJsonPath('data.pagination.total', 0);
    }

    public function test_journal_is_private_and_an_empty_day_creates_no_rows(): void
    {
        $this->getJson('/api/gold-journal/2026-12-15')->assertUnauthorized();
        $this->putJson('/api/gold-journal/2026-12-15/trades/'.Str::uuid(), $this->payload())->assertUnauthorized();
        $this->actingAs(User::factory()->create());
        $this->getJson('/api/gold-journal/2026-12-15')->assertSuccessful()->assertJsonPath('data.trades', [])->assertJsonPath('data.summary.net_pnl', null);
        $this->getJson('/api/gold-journal/2026-12-15/trades/'.Str::uuid())->assertSuccessful()->assertJsonPath('data.saved_at', null);
        $this->assertDatabaseCount('gold_journal_trades', 0);
    }

    public function test_trade_is_saved_once_with_ist_times_and_stale_updates_are_rejected(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-16T01:00:00+05:30'));
        $user = User::factory()->create();
        $this->actingAs($user);
        $key = (string) Str::uuid();
        $url = '/api/gold-journal/2026-12-15/trades/'.$key;
        $this->putJson($url, $this->payload(['user_id' => 999, 'planned_setup' => ['trigger' => 'Fake']]))->assertSuccessful()->assertJsonPath('data.revision', 1)->assertJsonPath('data.entry_at', '2026-12-15T10:00')->assertJsonPath('data.status', 'Open')->assertJsonPath('data.planned_setup', null);
        $this->assertDatabaseHas('gold_journal_trades', ['user_id' => $user->id, 'entry_at' => '2026-12-15 04:30:00', 'key' => $key]);
        $this->putJson($url, $this->payload())->assertUnprocessable()->assertJsonValidationErrors('revision');
        $this->putJson($url, $this->payload(['revision' => 1, 'exit_at' => '2026-12-16T00:15', 'exit_price' => 14010, 'net_pnl' => '10.10', 'charges' => 5]))->assertSuccessful()->assertJsonPath('data.status', 'Closed');
        $this->getJson('/api/gold-journal/2026-12-15')->assertJsonPath('data.summary.net_pnl', '10.10');
        $this->assertDatabaseCount('gold_journal_trades', 1);
    }

    public function test_linked_setup_is_preserved_after_edits_and_deletion(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 15)->setTime(5, 0));
        $this->actingAs(User::factory()->create());
        $setupKey = (string) Str::uuid();
        $this->putJson('/api/gold-trading-plan/2026-12-15', ['setups' => [['key' => $setupKey, 'trigger' => 'Break 14020', 'stop_price' => 14000]]])->assertSuccessful();
        $url = '/api/gold-journal/2026-12-15/trades/'.Str::uuid();
        $this->putJson($url, $this->payload(['setup_key' => $setupKey]))->assertSuccessful()->assertJsonPath('data.planned_setup.trigger', 'Break 14020');
        $this->putJson('/api/gold-trading-plan/2026-12-15', ['setups' => [['key' => $setupKey, 'trigger' => 'Changed']]])->assertSuccessful();
        $this->putJson($url, $this->payload(['revision' => 1, 'setup_key' => $setupKey, 'actual_stop' => 13980]))->assertSuccessful()->assertJsonPath('data.planned_setup.stop_price', '14000.0000');
        $this->putJson('/api/gold-trading-plan/2026-12-15', ['setups' => []])->assertSuccessful();
        $this->putJson($url, $this->payload(['revision' => 2, 'setup_key' => $setupKey]))->assertSuccessful()->assertJsonPath('data.planned_setup.trigger', 'Break 14020');
        $this->getJson($url)->assertJsonPath('data.planned_setup.saved_at', '2026-12-15T05:00:00.000000Z');
    }

    public function test_summary_excludes_open_and_missing_results_and_counts_breakeven(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        GoldJournalTrade::factory()->create(['user_id' => $user->id]);
        foreach (['100.10', '-20.20', '0.00', null] as $net) {
            GoldJournalTrade::factory()->create(['user_id' => $user->id, 'exit_at' => '2026-12-15 05:00:00', 'exit_price' => 14010, 'net_pnl' => $net]);
        }
        GoldJournalTrade::factory()->create(['user_id' => $user->id, 'trading_date' => '2026-12-14', 'net_pnl' => 999, 'exit_at' => '2026-12-14 05:00:00']);
        $this->getJson('/api/gold-journal/2026-12-15')->assertSuccessful()->assertJsonPath('data.summary.trade_count', 5)->assertJsonPath('data.summary.open_count', 1)->assertJsonPath('data.summary.net_pnl', '79.90')->assertJsonPath('data.summary.provisional', true)->assertJsonPath('data.summary.win_rate', 33.3)->assertJsonPath('data.summary.breakeven', 1);
    }

    public function test_postmarket_uses_journal_without_erasing_legacy_daily_result(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        GoldPostmarket::factory()->create(['user_id' => $user->id, 'trading_date' => '2026-12-15', 'net_pnl' => 500]);
        $this->getJson('/api/gold-postmarket/2026-12-15')->assertJsonPath('data.effective_net_pnl', '500.00')->assertJsonPath('data.pnl_source', 'manual');
        GoldJournalTrade::factory()->create(['user_id' => $user->id, 'exit_at' => '2026-12-15 05:00:00', 'exit_price' => 14010, 'net_pnl' => '42.15', 'charges' => '10.00']);
        $this->putJson('/api/gold-postmarket/2026-12-15', ['net_pnl' => 999, 'activity' => 'No trade'])->assertSuccessful()->assertJsonPath('data.effective_net_pnl', '42.15')->assertJsonPath('data.net_pnl', '500.00')->assertJsonPath('data.effective_activity', 'Traded')->assertJsonPath('data.pnl_source', 'journal');
        $this->assertDatabaseHas('gold_postmarkets', ['user_id' => $user->id, 'net_pnl' => 500]);
    }

    public function test_owner_and_date_scoping_includes_private_images_and_setup_links(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $this->actingAs($owner);
        $setupKey = (string) Str::uuid();
        $this->putJson('/api/gold-trading-plan/2026-12-15', ['setups' => [['key' => $setupKey, 'side' => 'Sell']]])->assertSuccessful();
        $key = (string) Str::uuid();
        $url = '/api/gold-journal/2026-12-15/trades/'.$key;
        $payload = $this->payload(['_method' => 'PUT', 'images' => [UploadedFile::fake()->image('entry.png')]]);
        $imageUrl = $this->post($url, $payload, ['Accept' => 'application/json'])->assertSuccessful()->assertJsonCount(1, 'data.images')->json('data.images.0.url');
        Storage::disk('local')->assertExists(GoldAnalysisImage::query()->firstOrFail()->path);
        $this->get($imageUrl)->assertSuccessful();
        $this->actingAs(User::factory()->create());
        $this->getJson('/api/gold-journal/2026-12-15')->assertJsonPath('data.trades', []);
        $this->getJson($url)->assertJsonPath('data.saved_at', null);
        $this->get($imageUrl)->assertNotFound();
        $this->putJson('/api/gold-journal/2026-12-15/trades/'.Str::uuid(), $this->payload(['setup_key' => $setupKey]))->assertUnprocessable()->assertJsonValidationErrors('setup_key');
        $this->actingAs($owner);
        $this->putJson('/api/gold-journal/2026-12-14/trades/'.Str::uuid(), $this->payload(['entry_at' => '2026-12-14T10:00', 'setup_key' => $setupKey]))->assertUnprocessable()->assertJsonValidationErrors('setup_key');
    }

    #[DataProvider('exitTimeBoundaries')]
    public function test_exit_time_cannot_be_in_the_future(string $exitAt, bool $allowed): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-15T15:00:00+05:30'));
        $this->actingAs(User::factory()->create());
        $key = (string) Str::uuid();
        $response = $this->putJson('/api/gold-journal/2026-12-15/trades/'.$key, $this->payload(['exit_at' => $exitAt, 'exit_price' => 14010]));
        if ($allowed) {
            $response->assertCreated()->assertJsonPath('data.exit_at', $exitAt);
            $this->assertDatabaseHas('gold_journal_trades', ['key' => $key]);
        } else {
            $response->assertUnprocessable()->assertJsonPath('errors.exit_at.0', 'Exit time cannot be later than the current date and time in IST.');
            $this->assertDatabaseCount('gold_journal_trades', 0);
        }
    }

    public static function exitTimeBoundaries(): array
    {
        return [
            'past' => ['2026-12-15T14:59', true],
            'current moment' => ['2026-12-15T15:00', true],
            'later today' => ['2026-12-15T15:01', false],
            'tomorrow' => ['2026-12-16T10:00', false],
        ];
    }

    public function test_a_future_exit_cannot_overwrite_a_saved_trade(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-15T15:00:00+05:30'));
        $this->actingAs(User::factory()->create());
        $key = (string) Str::uuid();
        $url = '/api/gold-journal/2026-12-15/trades/'.$key;
        $this->putJson($url, $this->payload(['exit_at' => '2026-12-15T14:00', 'exit_price' => 14010]))->assertCreated();
        $this->putJson($url, $this->payload(['revision' => 1, 'exit_at' => '2026-12-16T10:00', 'exit_price' => 14020]))->assertUnprocessable()->assertJsonValidationErrors('exit_at');
        $this->assertDatabaseHas('gold_journal_trades', ['key' => $key, 'revision' => 1, 'exit_at' => '2026-12-15 08:30:00']);
    }

    #[DataProvider('entryTimeBoundaries')]
    public function test_entry_time_is_restricted_to_gold_petal_hours(string $time, bool $allowed): void
    {
        $this->actingAs(User::factory()->create());
        $key = (string) Str::uuid();
        $response = $this->putJson('/api/gold-journal/2026-12-15/trades/'.$key, $this->payload(['entry_at' => '2026-12-15T'.$time]));
        if ($allowed) {
            $response->assertCreated()->assertJsonPath('data.entry_at', '2026-12-15T'.$time);
            $this->assertDatabaseHas('gold_journal_trades', ['key' => $key]);
        } else {
            $response->assertUnprocessable()->assertJsonPath('errors.entry_at.0', 'Gold Petal entry time must be between 9:00 am and 11:30 pm IST.');
            $this->assertDatabaseCount('gold_journal_trades', 0);
        }
    }

    public static function entryTimeBoundaries(): array
    {
        return ['before open' => ['08:59', false], 'at open' => ['09:00', true], 'at close' => ['23:30', true], 'after close' => ['23:31', false]];
    }

    public function test_an_invalid_entry_time_cannot_overwrite_a_saved_trade(): void
    {
        $this->actingAs(User::factory()->create());
        $key = (string) Str::uuid();
        $url = '/api/gold-journal/2026-12-15/trades/'.$key;
        $this->putJson($url, $this->payload())->assertCreated();
        $this->putJson($url, $this->payload(['revision' => 1, 'entry_at' => '2026-12-15T02:00']))
            ->assertUnprocessable()->assertJsonValidationErrors('entry_at');
        $this->assertDatabaseHas('gold_journal_trades', ['key' => $key, 'revision' => 1, 'entry_at' => '2026-12-15 04:30:00']);
    }

    public function test_trade_type_is_saved_editable_and_not_guessed_for_existing_trades(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-18T18:00:00+05:30'));
        $this->actingAs(User::factory()->create());
        $key = (string) Str::uuid();
        $url = '/api/gold-journal/2026-12-15/trades/'.$key;
        $this->putJson($url, $this->payload(['trade_type' => 'Swing', 'exit_at' => '2026-12-17T11:00', 'exit_price' => 14010]))->assertCreated()->assertJsonPath('data.trade_type', 'Swing');
        $this->getJson('/api/gold-journal/2026-12-15')->assertJsonPath('data.trades.0.trade_type', 'Swing');
        $this->getJson('/api/gold-postmarket/2026-12-15')->assertJsonPath('data.trades.0.trade_type', 'Swing');
        $this->getJson('/api/gold-weekly-review/2026-12-14/report')->assertJsonPath('data.trades.0.trade_type', 'Swing');
        $this->putJson($url, $this->payload(['revision' => 1, 'trade_type' => 'Intraday']))->assertOk()->assertJsonPath('data.trade_type', 'Intraday');
        $this->putJson($url, $this->payload(['revision' => 2]))->assertOk()->assertJsonPath('data.trade_type', 'Intraday');
        $this->assertDatabaseHas('gold_journal_trades', ['key' => $key, 'trade_type' => 'Intraday']);
        $this->putJson($url, $this->payload(['revision' => 3, 'trade_type' => null]))->assertOk()->assertJsonPath('data.trade_type', null);
        $this->putJson('/api/gold-journal/2026-12-15/trades/'.Str::uuid(), $this->payload())->assertCreated()->assertJsonPath('data.trade_type', null);
    }

    #[DataProvider('invalidTrades')]
    public function test_invalid_execution_is_rejected_with_422(array $changes, string $field): void
    {
        $this->actingAs(User::factory()->create());
        $this->putJson('/api/gold-journal/2026-12-15/trades/'.Str::uuid(), $this->payload($changes))->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertDatabaseCount('gold_journal_trades', 0);
    }

    public static function invalidTrades(): array
    {
        return [
            'contract required' => [['contract' => null], 'contract'],
            'side' => [['side' => 'Short'], 'side'],
            'unsupported trade type' => [['trade_type' => 'Scalping'], 'trade_type'],
            'size' => [['lots' => 0], 'lots'],
            'precision' => [['entry_price' => '1.12345'], 'entry_price'],
            'wrong date' => [['entry_at' => '2026-12-14T23:50'], 'entry_at'],
            'exit before entry' => [['exit_at' => '2026-12-15T09:00', 'exit_price' => 14000], 'exit_at'],
            'missing exit price' => [['exit_at' => '2026-12-15T11:00'], 'exit_price'],
            'open result' => [['net_pnl' => 100], 'net_pnl'],
            'negative charges' => [['charges' => -1], 'charges'],
        ];
    }
}
