<?php

namespace Tests\Feature;

use App\Models\GoldAnalysisImage;
use App\Models\GoldJournalTrade;
use App\Models\GoldPlaybookSetup;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GoldPlaybookTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['sanctum.stateful' => ['localhost:5173']]);
        $this->withHeader('Origin', 'http://localhost:5173');
    }

    private function tradePayload(array $changes = []): array
    {
        return array_replace(['revision' => 0, 'contract' => 'Gold Petal Dec 2026', 'side' => 'Buy', 'entry_at' => '2026-12-15T10:00', 'entry_price' => 14000, 'lots' => 1], $changes);
    }

    public function test_playbook_is_private_and_reading_does_not_create_setups(): void
    {
        $key = (string) Str::uuid();
        $this->getJson('/api/gold-playbook')->assertUnauthorized();
        $this->getJson('/api/gold-playbook/'.$key)->assertUnauthorized();
        $this->putJson('/api/gold-playbook/'.$key, ['name' => 'Test', 'revision' => 0])->assertUnauthorized();
        $this->actingAs(User::factory()->create());
        $this->getJson('/api/gold-playbook')->assertOk()->assertJsonPath('data', []);
        $this->getJson('/api/gold-playbook/'.$key)->assertOk()->assertJsonPath('data.saved_at', null)->assertJsonPath('data.images', []);
        $this->assertDatabaseCount('gold_playbook_setups', 0);
    }

    public function test_setup_can_be_created_updated_and_reopened_without_duplicate_or_stale_overwrite(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $key = (string) Str::uuid();
        $url = '/api/gold-playbook/'.$key;
        $this->putJson($url, ['name' => 'Breakout retest', 'revision' => 0, 'user_id' => 999, 'instrument' => 'Nifty'])->assertCreated()->assertJsonPath('data.instrument', 'Gold Petal')->assertJsonPath('data.revision', 1);
        $this->putJson($url, ['name' => 'Stale change', 'revision' => 0])->assertUnprocessable()->assertJsonValidationErrors('revision');
        $this->putJson($url, ['name' => 'Breakout retest', 'revision' => 1, 'entry_rules' => 'Wait for a retest.', 'invalidation' => 'Below support.', 'exit_plan' => 'Next resistance.'])->assertOk()->assertJsonPath('data.revision', 2);
        $this->getJson($url)->assertOk()->assertJsonPath('data.entry_rules', 'Wait for a retest.');
        $this->assertDatabaseHas('gold_playbook_setups', ['user_id' => $user->id, 'key' => $key, 'revision' => 2, 'invalidation' => 'Below support.']);
        $this->assertDatabaseCount('gold_playbook_setups', 1);
    }

    public function test_setups_and_journal_options_are_scoped_to_the_current_owner(): void
    {
        $owner = User::factory()->create();
        $foreign = GoldPlaybookSetup::factory()->create(['name' => 'Private setup']);
        $own = GoldPlaybookSetup::factory()->create(['user_id' => $owner->id, 'name' => 'My setup']);
        $this->actingAs($owner);
        $this->getJson('/api/gold-playbook')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.key', $own->key);
        $this->getJson('/api/gold-playbook/'.$foreign->key)->assertOk()->assertJsonPath('data.saved_at', null);
        $url = '/api/gold-journal/2026-12-15/trades/'.Str::uuid();
        $this->getJson($url)->assertOk()->assertJsonCount(1, 'playbook')->assertJsonPath('playbook.0.key', $own->key);
        $this->putJson($url, $this->tradePayload(['playbook_key' => $foreign->key]))->assertUnprocessable()->assertJsonValidationErrors('playbook_key');
        $this->assertDatabaseCount('gold_journal_trades', 0);
        $this->assertDatabaseHas('gold_playbook_setups', ['key' => $foreign->key, 'name' => 'Private setup', 'user_id' => $foreign->user_id]);
    }

    public function test_playbook_images_are_private_multiple_and_preserved_when_editing(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create());
        $url = '/api/gold-playbook/'.Str::uuid();
        $response = $this->post($url, ['_method' => 'PUT', 'revision' => 0, 'name' => 'Retest', 'images' => [UploadedFile::fake()->image('entry.png', 30, 30), UploadedFile::fake()->image('target.png', 40, 40)]], ['Accept' => 'application/json'])->assertCreated()->assertJsonCount(2, 'data.images');
        $imageUrl = $response->json('data.images.0.url');
        foreach (GoldAnalysisImage::query()->get() as $image) {
            Storage::disk('local')->assertExists($image->path);
        }
        $this->get($imageUrl)->assertOk();
        $this->putJson($url, ['revision' => 1, 'name' => 'Retest updated'])->assertOk()->assertJsonCount(2, 'data.images');
        $setupKey = GoldPlaybookSetup::query()->firstOrFail()->key;
        $this->putJson('/api/gold-journal/2026-12-15/trades/'.Str::uuid(), $this->tradePayload(['playbook_key' => $setupKey]))->assertCreated()->assertJsonPath('data.playbook_setup.images.0.url', $imageUrl)->assertJsonCount(2, 'data.playbook_setup.images');
        $this->actingAs(User::factory()->create());
        $this->get($imageUrl)->assertNotFound();
    }

    public function test_invalid_upload_does_not_create_a_setup(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create());
        $this->post('/api/gold-playbook/'.Str::uuid(), ['_method' => 'PUT', 'revision' => 0, 'name' => 'Retest', 'images' => [UploadedFile::fake()->create('script.txt', 10, 'text/plain')]], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('images.0');
        $this->assertDatabaseCount('gold_playbook_setups', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_trade_retains_original_playbook_rules_after_the_library_changes(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-15T12:00:00+05:30'));
        $user = User::factory()->create();
        $this->actingAs($user);
        $playbook = GoldPlaybookSetup::factory()->create(['user_id' => $user->id, 'entry_rules' => 'Original entry', 'invalidation' => 'Original stop']);
        $dailyKey = (string) Str::uuid();
        $this->putJson('/api/gold-trading-plan/2026-12-15', ['setups' => [['key' => $dailyKey, 'trigger' => 'Daily trigger']]])->assertSuccessful();
        $url = '/api/gold-journal/2026-12-15/trades/'.Str::uuid();
        $payload = $this->tradePayload(['playbook_key' => $playbook->key, 'setup_key' => $dailyKey, 'playbook_setup' => ['entry_rules' => 'Forged']]);
        $this->putJson($url, $payload)->assertCreated()->assertJsonPath('data.playbook_setup.entry_rules', 'Original entry')->assertJsonPath('data.planned_setup.trigger', 'Daily trigger');
        $this->putJson('/api/gold-playbook/'.$playbook->key, ['revision' => 1, 'name' => 'Updated library name', 'entry_rules' => 'Updated entry'])->assertOk();
        $this->putJson($url, array_replace($payload, ['revision' => 1, 'notes' => 'Review']))->assertOk()->assertJsonPath('data.playbook_setup.entry_rules', 'Original entry')->assertJsonPath('data.playbook_setup.invalidation', 'Original stop');
        $this->getJson('/api/gold-postmarket/2026-12-15')->assertOk()->assertJsonPath('data.trades.0.playbook_setup.entry_rules', 'Original entry');
        $this->assertDatabaseHas('gold_journal_trades', ['playbook_key' => $playbook->key, 'notes' => 'Review']);
    }

    public function test_trade_can_change_or_remove_playbook_links_and_omission_keeps_existing_link(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $first = GoldPlaybookSetup::factory()->create(['user_id' => $user->id, 'name' => 'First']);
        $second = GoldPlaybookSetup::factory()->create(['user_id' => $user->id, 'name' => 'Second']);
        $url = '/api/gold-journal/2026-12-15/trades/'.Str::uuid();
        $this->putJson($url, $this->tradePayload(['playbook_key' => $first->key]))->assertCreated();
        $this->putJson($url, $this->tradePayload(['revision' => 1]))->assertOk()->assertJsonPath('data.playbook_setup.name', 'First');
        $this->putJson($url, $this->tradePayload(['revision' => 2, 'playbook_key' => $second->key]))->assertOk()->assertJsonPath('data.playbook_setup.name', 'Second');
        $this->putJson($url, $this->tradePayload(['revision' => 3, 'playbook_key' => null]))->assertOk()->assertJsonPath('data.playbook_key', null)->assertJsonPath('data.playbook_setup', null);
        $this->assertSame(null, GoldJournalTrade::query()->firstOrFail()->playbook_setup);
    }

    #[DataProvider('invalidSetups')]
    public function test_invalid_setup_is_rejected(array $changes, string $field): void
    {
        $this->actingAs(User::factory()->create());
        $this->putJson('/api/gold-playbook/'.Str::uuid(), array_replace(['name' => 'Test', 'revision' => 0], $changes))->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertDatabaseCount('gold_playbook_setups', 0);
    }

    public static function invalidSetups(): array
    {
        return [
            [['name' => '  '], 'name'], [['name' => str_repeat('x', 121)], 'name'],
            [['entry_rules' => str_repeat('x', 5001)], 'entry_rules'], [['invalidation' => str_repeat('x', 5001)], 'invalidation'],
            [['exit_plan' => str_repeat('x', 5001)], 'exit_plan'], [['revision' => -1], 'revision'],
        ];
    }
}
