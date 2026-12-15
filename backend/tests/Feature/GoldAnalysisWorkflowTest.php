<?php

namespace Tests\Feature;

use App\Models\GoldAnalysisImage;
use App\Models\GoldPostmarket;
use App\Models\GoldPremarket;
use App\Models\GoldTradingSetup;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GoldAnalysisWorkflowTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['sanctum.stateful' => ['localhost:5173']]);
        $this->withHeader('Origin', 'http://localhost:5173');
    }

    public function test_new_tabs_are_private_and_reading_an_empty_day_does_not_create_records(): void
    {
        $this->getJson('/api/gold-trading-plan/2026-12-15')->assertUnauthorized();
        $this->putJson('/api/gold-postmarket/2026-12-15', [])->assertUnauthorized();
        $this->getJson('/api/gold-analysis-images/1')->assertUnauthorized();
        $this->get('/api/gold-analysis-images/1')->assertUnauthorized();
        $this->actingAs(User::factory()->create());
        $this->getJson('/api/gold-trading-plan/2026-12-15')->assertOk()->assertJsonPath('data.setups', [])->assertJsonPath('data.saved_at', null);
        $this->getJson('/api/gold-postmarket/2026-12-15')->assertOk()->assertJsonPath('data.saved_at', null);
        $this->assertDatabaseCount('gold_trading_plans', 0);
        $this->assertDatabaseCount('gold_postmarkets', 0);
    }

    public function test_setup_counts_and_decimal_profit_totals_restore_without_empty_cards(): void
    {
        $this->actingAs(User::factory()->create());
        $setups = [
            ['key' => (string) Str::uuid(), 'side' => 'Buy', 'expected_profit' => '500.10'],
            ['key' => (string) Str::uuid(), 'side' => 'Sell', 'expected_profit' => '700.20'],
            ['key' => (string) Str::uuid(), 'trigger' => 'Breakout', 'expected_profit' => 0],
            ['key' => (string) Str::uuid()],
        ];
        $this->putJson('/api/gold-trading-plan/2026-12-15', ['setups' => $setups])->assertSuccessful()
            ->assertJsonPath('data.summary.expected_trades', 3)->assertJsonPath('data.summary.expected_profit', '1200.30')
            ->assertJsonPath('data.summary.profit_incomplete', false);
        $this->getJson('/api/gold-trading-plan/2026-12-15')->assertJsonCount(3, 'data.setups')
            ->assertJsonPath('data.setups.0.key', $setups[0]['key'])->assertJsonPath('data.setups.1.side', 'Sell');
        $this->assertDatabaseCount('gold_trading_setups', 3);
    }

    public function test_missing_profit_is_marked_incomplete_and_all_setups_can_be_removed(): void
    {
        $this->actingAs(User::factory()->create());
        $this->putJson('/api/gold-trading-plan/2026-12-15', ['setups' => [
            ['key' => (string) Str::uuid(), 'notes' => 'Partial setup'], ['key' => (string) Str::uuid(), 'expected_profit' => '25.00'],
        ]])->assertSuccessful()->assertJsonPath('data.summary.profit_incomplete', true)->assertJsonPath('data.summary.expected_profit', '25.00');
        $this->putJson('/api/gold-trading-plan/2026-12-15', ['setups' => []])->assertSuccessful()
            ->assertJsonPath('data.summary.expected_trades', 0)->assertJsonPath('data.summary.profit_incomplete', false);
        $this->assertDatabaseCount('gold_trading_setups', 0);
        $this->assertDatabaseCount('gold_trading_plans', 1);
    }

    public function test_setup_edits_keep_identity_and_images_and_removal_cleans_its_files(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create());
        $key = (string) Str::uuid();
        $payload = ['_method' => 'PUT', 'setups' => [['key' => $key, 'side' => 'Buy', 'images' => [UploadedFile::fake()->image('entry.png')]]]];
        $this->post('/api/gold-trading-plan/2026-12-15', $payload, ['Accept' => 'application/json'])->assertSuccessful()->assertJsonCount(1, 'data.setups.0.images');
        $id = GoldTradingSetup::query()->firstOrFail()->id;
        $path = GoldAnalysisImage::query()->firstOrFail()->path;
        $this->putJson('/api/gold-trading-plan/2026-12-15', ['setups' => [['key' => $key, 'side' => 'Sell', 'expected_profit' => 100]]])
            ->assertSuccessful()->assertJsonCount(1, 'data.setups.0.images');
        $this->assertDatabaseHas('gold_trading_setups', ['id' => $id, 'side' => 'Sell']);
        $this->putJson('/api/gold-trading-plan/2026-12-15', ['setups' => []])->assertSuccessful();
        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseCount('gold_analysis_images', 0);
    }

    public function test_no_trade_and_traded_reviews_save_partial_values_and_signed_pnl(): void
    {
        $this->actingAs(User::factory()->create());
        $this->putJson('/api/gold-postmarket/2026-12-15', ['activity' => 'No trade', 'no_trade_reason' => 'Waited for an event', 'rating' => 8])
            ->assertSuccessful()->assertJsonPath('data.net_pnl', null);
        $this->putJson('/api/gold-postmarket/2026-12-15', [
            'activity' => 'Traded', 'net_pnl' => '-125.50', 'adherence' => 'Broke plan', 'next_improvement' => 'Wait for the retest',
        ])->assertSuccessful()->assertJsonPath('data.net_pnl', '-125.50')->assertJsonPath('data.rating', null);
        $this->getJson('/api/gold-postmarket/2026-12-15')->assertJsonPath('data.activity', 'Traded')
            ->assertJsonPath('data.adherence', 'Broke plan')->assertJsonPath('data.next_improvement', 'Wait for the retest');
        $this->assertDatabaseCount('gold_postmarkets', 1);
    }

    public function test_dates_and_owners_are_independent_and_references_use_the_same_day(): void
    {
        $owner = User::factory()->create();
        GoldPremarket::factory()->create(['user_id' => $owner, 'trading_date' => '2026-12-15', 'bias' => 'Bullish', 'max_lots' => 2]);
        $this->actingAs($owner);
        $this->putJson('/api/gold-trading-plan/2026-12-15', ['setups' => [['key' => (string) Str::uuid(), 'expected_profit' => 500]]])->assertSuccessful()
            ->assertJsonPath('reference.bias', 'Bullish');
        $this->getJson('/api/gold-postmarket/2026-12-15')->assertJsonPath('reference.summary.expected_profit', '500.00');
        $this->getJson('/api/gold-trading-plan/2026-12-16')->assertJsonPath('data.setups', [])->assertJsonPath('reference', null);
        $this->actingAs(User::factory()->create());
        $this->getJson('/api/gold-trading-plan/2026-12-15')->assertJsonPath('data.setups', [])->assertJsonPath('reference', null);
        $this->putJson('/api/gold-postmarket/2026-12-15', ['user_id' => $owner->id, 'net_pnl' => 0])->assertSuccessful()->assertJsonPath('reference', null);
        $this->assertDatabaseMissing('gold_postmarkets', ['user_id' => $owner->id]);
    }

    public function test_review_images_are_private_and_retrying_does_not_duplicate_them(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create());
        $file = UploadedFile::fake()->image('review.png');
        $url = null;
        foreach ([1, 2] as $attempt) {
            $response = $this->post('/api/gold-postmarket/2026-12-15', [
                '_method' => 'PUT', 'images' => [$file], 'activity' => 'Traded', 'net_pnl' => 0,
            ], ['Accept' => 'application/json'])->assertSuccessful()->assertJsonCount(1, 'data.images');
            $url = $response->json('data.images.0.url');
        }
        $this->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs(User::factory()->create());
        $this->getJson($url)->assertNotFound();
        $this->assertDatabaseCount('gold_analysis_images', 1);
        $this->assertCount(1, Storage::disk('local')->allFiles());
    }

    public function test_setup_images_cannot_be_read_by_another_owner(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create());
        $response = $this->post('/api/gold-trading-plan/2026-12-15', [
            '_method' => 'PUT', 'setups' => [['key' => (string) Str::uuid(), 'images' => [UploadedFile::fake()->image('chart.png')]]],
        ], ['Accept' => 'application/json'])->assertSuccessful();
        $url = $response->json('data.setups.0.images.0.url');
        $this->get($url)->assertOk();
        $this->actingAs(User::factory()->create());
        $this->getJson($url)->assertNotFound();
    }

    public function test_invalid_dates_images_and_unknown_setup_fields_are_rejected(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create());
        $this->getJson('/api/gold-postmarket/2026-02-30')->assertUnprocessable();
        $this->putJson('/api/gold-trading-plan/invalid', ['setups' => []])->assertUnprocessable();
        $this->putJson('/api/gold-trading-plan/2026-12-15', ['setups' => [['key' => (string) Str::uuid(), 'user_id' => 999]]])
            ->assertUnprocessable()->assertJsonValidationErrors('setups.0');
        $this->post('/api/gold-postmarket/2026-12-15', [
            '_method' => 'PUT', 'images' => [UploadedFile::fake()->create('bad.svg', 1, 'image/svg+xml')],
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('images.0');
        $this->assertDatabaseCount('gold_postmarkets', 0);
    }

    #[DataProvider('invalidInputs')]
    public function test_invalid_values_do_not_replace_saved_data(string $section, array $body, string $field): void
    {
        $user = User::factory()->create();
        GoldPostmarket::factory()->create(['user_id' => $user, 'trading_date' => '2026-12-15', 'review_notes' => 'Original review']);
        $this->actingAs($user);
        $this->putJson('/api/'.$section.'/2026-12-15', $body)->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertDatabaseHas('gold_postmarkets', ['review_notes' => 'Original review']);
    }

    public static function invalidInputs(): array
    {
        return [
            'negative expected profit' => ['gold-trading-plan', ['setups' => [['expected_profit' => -1]]], 'setups.0.expected_profit'],
            'fractional lots' => ['gold-trading-plan', ['setups' => [['lots' => '1.5']]], 'setups.0.lots'],
            'zero lots' => ['gold-trading-plan', ['setups' => [['lots' => 0]]], 'setups.0.lots'],
            'invalid side' => ['gold-trading-plan', ['setups' => [['side' => 'Unknown']]], 'setups.0.side'],
            'invalid price' => ['gold-trading-plan', ['setups' => [['entry_price' => -1]]], 'setups.0.entry_price'],
            'too many currency decimals' => ['gold-postmarket', ['net_pnl' => '1.001'], 'net_pnl'],
            'invalid activity' => ['gold-postmarket', ['activity' => 'Unknown'], 'activity'],
            'invalid adherence' => ['gold-postmarket', ['adherence' => 'Unknown'], 'adherence'],
            'invalid rating' => ['gold-postmarket', ['rating' => 11], 'rating'],
        ];
    }
}
