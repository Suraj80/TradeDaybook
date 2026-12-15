<?php

namespace Tests\Feature;

use App\Models\GoldAnalysisImage;
use App\Models\GoldJournalTrade;
use App\Models\GoldPlaybookSetup;
use App\Models\GoldPremarket;
use App\Models\PersonalNote;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class GoldDeletionTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['sanctum.stateful' => ['localhost:5173']]);
        $this->withHeader('Origin', 'http://localhost:5173');
    }

    public function test_deletion_is_private_scoped_and_requires_the_current_revision(): void
    {
        $this->deleteJson('/api/gold-journal/2026-12-15/trades/'.Str::uuid(), ['revision' => 1])->assertUnauthorized();
        $this->deleteJson('/api/gold-playbook/'.Str::uuid(), ['revision' => 1])->assertUnauthorized();
        $user = User::factory()->create();
        $trade = GoldJournalTrade::factory()->create(['user_id' => $user->id]);
        $setup = GoldPlaybookSetup::factory()->create(['user_id' => $user->id]);
        $tradeUrl = '/api/gold-journal/2026-12-15/trades/'.$trade->key;
        $setupUrl = '/api/gold-playbook/'.$setup->key;
        $this->actingAs(User::factory()->create());
        $this->deleteJson($tradeUrl, ['revision' => 1])->assertNotFound();
        $this->deleteJson($setupUrl, ['revision' => 1])->assertNotFound();
        $this->actingAs($user);
        $this->deleteJson('/api/gold-journal/2026-12-14/trades/'.$trade->key, ['revision' => 1])->assertNotFound();
        foreach ([$tradeUrl, $setupUrl] as $url) {
            $this->deleteJson($url, [])->assertUnprocessable()->assertJsonValidationErrors('revision');
            $this->deleteJson($url, ['revision' => 0])->assertUnprocessable()->assertJsonValidationErrors('revision');
        }
        $this->assertDatabaseHas('gold_journal_trades', ['id' => $trade->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('gold_playbook_setups', ['id' => $setup->id, 'deleted_at' => null]);
    }

    public function test_deleting_trade_recalculates_journal_review_calendar_weekly_and_risk_totals(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        GoldPremarket::factory()->create(['user_id' => $user->id, 'trading_date' => '2026-12-15', 'max_daily_loss' => 100, 'max_lots' => 2]);
        $loser = GoldJournalTrade::factory()->create(['user_id' => $user->id, 'exit_at' => '2026-12-15 05:00:00', 'net_pnl' => '-150.00', 'lots' => 3]);
        GoldJournalTrade::factory()->create(['user_id' => $user->id, 'exit_at' => '2026-12-15 06:00:00', 'net_pnl' => '25.00', 'lots' => 1]);
        $note = PersonalNote::factory()->create(['user_id' => $user->id]);
        $this->deleteJson('/api/gold-journal/2026-12-15/trades/'.$loser->key, ['revision' => 1])->assertNoContent();
        $this->assertSoftDeleted('gold_journal_trades', ['id' => $loser->id]);
        $this->getJson('/api/gold-journal/2026-12-15')->assertOk()->assertJsonCount(1, 'data.trades')->assertJsonPath('data.summary.net_pnl', '25.00')->assertJsonPath('data.risk.loss_status', 'Within limits')->assertJsonPath('data.risk.lot_status', 'Within limits');
        $this->getJson('/api/gold-postmarket/2026-12-15')->assertJsonPath('data.effective_net_pnl', '25.00')->assertJsonCount(1, 'data.trades');
        $this->getJson('/api/gold-calendar/2026-12')->assertJsonPath('data.summary.net_pnl', '25.00')->assertJsonPath('data.summary.recorded_trades', 1);
        $this->getJson('/api/gold-weekly-review/2026-12-14/report')->assertJsonPath('data.summary.net_pnl', '25.00')->assertJsonCount(1, 'data.trades');
        $this->assertDatabaseHas('personal_notes', ['id' => $note->id, 'deleted_at' => null]);
    }

    public function test_deleted_trade_cannot_be_reopened_or_resurrected_by_a_stale_save(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create());
        $url = '/api/gold-journal/2026-12-15/trades/'.Str::uuid();
        $payload = ['revision' => 0, 'contract' => 'Gold Petal', 'side' => 'Buy', 'entry_at' => '2026-12-15T10:00', 'entry_price' => 14000, 'lots' => 1];
        $response = $this->post($url, [...$payload, '_method' => 'PUT', 'images' => [UploadedFile::fake()->image('trade.png')]], ['Accept' => 'application/json'])->assertCreated();
        $imageUrl = $response->json('data.images.0.url');
        $this->deleteJson($url, ['revision' => 1])->assertNoContent();
        $this->getJson($url)->assertNotFound();
        $this->putJson($url, [...$payload, 'revision' => 1])->assertConflict();
        $this->deleteJson($url, ['revision' => 1])->assertNotFound();
        $this->get($imageUrl)->assertNotFound();
        $this->getJson('/api/gold-journal/2026-12-15')->assertJsonPath('data.summary.trade_count', 0)->assertJsonPath('data.summary.net_pnl', null);
        Storage::disk('local')->assertExists(GoldAnalysisImage::query()->firstOrFail()->path);
    }

    public function test_deleting_playbook_setup_preserves_linked_trade_rules_and_example_images(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create());
        $key = (string) Str::uuid();
        $setupUrl = '/api/gold-playbook/'.$key;
        $setupPayload = ['revision' => 0, 'name' => 'Retest', 'entry_rules' => 'Wait for the retest'];
        $response = $this->post($setupUrl, [...$setupPayload, '_method' => 'PUT', 'images' => [UploadedFile::fake()->image('example.png')]], ['Accept' => 'application/json'])->assertCreated();
        $imageUrl = $response->json('data.images.0.url');
        $payload = ['revision' => 0, 'contract' => 'Gold Petal', 'side' => 'Buy', 'entry_at' => '2026-12-15T10:00', 'entry_price' => 14000, 'lots' => 1, 'playbook_key' => $key];
        $tradeUrl = '/api/gold-journal/2026-12-15/trades/'.Str::uuid();
        $this->putJson($tradeUrl, $payload)->assertCreated();
        $this->deleteJson($setupUrl, ['revision' => 1])->assertNoContent();
        $this->assertSoftDeleted('gold_playbook_setups', ['key' => $key]);
        $this->getJson('/api/gold-playbook')->assertJsonPath('data', []);
        $this->getJson($setupUrl)->assertNotFound();
        $this->putJson($setupUrl, [...$setupPayload, 'revision' => 1])->assertConflict();
        $this->getJson($tradeUrl)->assertJsonPath('data.playbook_setup.entry_rules', 'Wait for the retest')->assertJsonPath('data.playbook_setup.images.0.url', $imageUrl)->assertJsonPath('playbook', []);
        $this->putJson($tradeUrl, [...$payload, 'revision' => 1])->assertOk()->assertJsonPath('data.playbook_setup.name', 'Retest');
        $this->get($imageUrl)->assertOk();
        $this->putJson('/api/gold-journal/2026-12-15/trades/'.Str::uuid(), $payload)->assertUnprocessable()->assertJsonValidationErrors('playbook_key');
        $this->actingAs(User::factory()->create());
        $this->get($imageUrl)->assertNotFound();
    }
}
