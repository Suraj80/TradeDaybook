<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MetalIsolationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_same_date_gold_and_silver_plans_and_trades_stay_separate(): void
    {
        $this->actingAs(User::factory()->create());
        $date = '2026-12-15';
        $this->putJson('/api/gold-premarket/'.$date, ['bias' => 'Bullish', 'xauusd_direction' => 'Up', 'max_lots' => 2])->assertSuccessful();
        $this->withHeader('X-Metal-Instrument', 'silver100');
        $this->putJson('/api/gold-premarket/'.$date, ['bias' => 'Bearish', 'xagusd_direction' => 'Down', 'dxy_direction' => 'Sideways', 'max_lots' => 5])->assertSuccessful();
        $this->getJson('/api/gold-premarket/'.$date)->assertJsonPath('data.bias', 'Bearish')->assertJsonPath('data.xagusd_direction', 'Down');
        $this->putJson('/api/gold-trading-plan/'.$date, ['setups' => [['key' => 'b9778322-2511-47cd-b610-86cd475b9bc6', 'side' => 'Sell']]])->assertSuccessful();
        $this->putJson('/api/gold-journal/'.$date.'/trades/9c3018b0-8d16-4fc6-8d58-e7618bd4b3ec', [
            'revision' => 0, 'contract' => 'Silver100 Dec 2026', 'side' => 'Sell', 'entry_at' => $date.'T10:00', 'entry_price' => '2000', 'lots' => 1,
        ])->assertSuccessful();
        $this->getJson('/api/gold-dashboard/'.$date)->assertJsonPath('data.summary.trade_count', 1);
        $this->getJson('/api/gold-journal/'.$date)->assertJsonPath('data.risk.max_lots', 5);
        $this->withHeader('X-Metal-Instrument', 'gold_petal');
        $this->getJson('/api/gold-premarket/'.$date)->assertJsonPath('data.bias', 'Bullish')->assertJsonPath('data.xauusd_direction', 'Up')->assertJsonPath('data.dxy_direction', 'Sideways');
        $this->getJson('/api/gold-trading-plan/'.$date)->assertJsonCount(0, 'data.setups');
        $this->getJson('/api/gold-journal/'.$date)->assertJsonPath('data.summary.trade_count', 0)->assertJsonPath('data.risk.max_lots', 2);
        $this->getJson('/api/gold-dashboard/'.$date)->assertJsonPath('data.summary.trade_count', 0);
        $this->getJson('/api/gold-dashboard/'.$date.'?instrument=all')->assertJsonPath('data.summary.trade_count', 1)->assertJsonCount(1, 'data.instruments');
    }

    public function test_combined_results_include_both_metals_without_changing_instrument_views(): void
    {
        $this->actingAs(User::factory()->create());
        $date = '2026-12-15';
        $this->putJson('/api/gold-journal/'.$date.'/trades/a5a162b8-36ee-4414-91e5-1e087aa7543a', [
            'revision' => 0, 'contract' => 'Gold Petal', 'side' => 'Buy', 'entry_at' => $date.'T09:00', 'entry_price' => '9000',
            'exit_at' => $date.'T10:00', 'exit_price' => '9010', 'lots' => 1, 'net_pnl' => '10.00',
        ])->assertSuccessful();
        $this->withHeader('X-Metal-Instrument', 'silver100');
        $this->putJson('/api/gold-journal/'.$date.'/trades/c77cdb09-d2ac-4ead-9627-545a109485b2', [
            'revision' => 0, 'contract' => 'Silver100', 'side' => 'Buy', 'entry_at' => $date.'T09:30', 'entry_price' => '2000',
            'exit_at' => $date.'T10:30', 'exit_price' => '2005', 'lots' => 1, 'net_pnl' => '20.00',
        ])->assertSuccessful();
        $this->getJson('/api/gold-dashboard/'.$date)->assertJsonPath('data.summary.net_pnl', '20.00');
        $this->getJson('/api/gold-dashboard/'.$date.'?instrument=all')->assertJsonPath('data.summary.trade_count', 2)
            ->assertJsonPath('data.summary.net_pnl', '30.00')->assertJsonCount(2, 'data.instruments');
        $this->getJson('/api/gold-calendar/2026-12?instrument=all')->assertJsonPath('data.summary.recorded_trades', 2);
        $this->getJson('/api/gold-weekly-review/2026-12-14/report?instrument=all')->assertJsonPath('data.summary.trade_count', 2);
        $this->withHeader('X-Metal-Instrument', 'gold_petal');
        $this->getJson('/api/gold-dashboard/'.$date)->assertJsonPath('data.summary.net_pnl', '10.00');
    }

    public function test_silver_images_load_directly_only_for_their_owner_and_instrument(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $this->actingAs($owner)->withHeader('X-Metal-Instrument', 'silver100');
        $response = $this->post('/api/gold-premarket/2026-12-15', [
            '_method' => 'PUT', 'images' => [UploadedFile::fake()->image('silver.png')],
        ], ['Accept' => 'application/json']);
        $response->assertCreated()->assertJsonCount(1, 'data.images');
        $url = $response->json('data.images.0.url');
        $this->assertStringContainsString('instrument=silver100', $url);
        $this->withoutHeader('X-Metal-Instrument');
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get(strstr($url, '?', true))->assertNotFound();
        $this->actingAs(User::factory()->create());
        $this->get($url)->assertNotFound();
    }

    public function test_silver_setup_images_keep_their_instrument_in_private_urls(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create())->withHeader('X-Metal-Instrument', 'silver100');
        $response = $this->post('/api/gold-trading-plan/2026-12-15', [
            '_method' => 'PUT', 'setups' => [['key' => '67b9dcec-bc5e-4bf5-8128-a3192511f972', 'images' => [UploadedFile::fake()->image('silver-setup.png')]]],
        ], ['Accept' => 'application/json']);
        $response->assertSuccessful()->assertJsonCount(1, 'data.setups.0.images');
        $url = $response->json('data.setups.0.images.0.url');
        $this->assertStringContainsString('instrument=silver100', $url);
        $this->withoutHeader('X-Metal-Instrument');
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get(strstr($url, '?', true))->assertNotFound();
    }

    public function test_market_references_cannot_be_saved_under_the_wrong_metal(): void
    {
        $this->actingAs(User::factory()->create());
        $this->putJson('/api/gold-premarket/2026-12-15', ['xagusd_direction' => 'Up'])->assertUnprocessable()->assertJsonValidationErrors('xagusd_direction');
        $this->withHeader('X-Metal-Instrument', 'silver100');
        $this->putJson('/api/gold-premarket/2026-12-15', ['xauusd_direction' => 'Up'])->assertUnprocessable()->assertJsonValidationErrors('xauusd_direction');
    }

    public function test_playbook_and_weekly_reflections_are_separate_per_metal(): void
    {
        $this->actingAs(User::factory()->create());
        $setupKey = '324c1282-8f1a-45f9-a66c-a2071e63f193';
        $week = '2026-12-14';
        $this->putJson('/api/gold-playbook/'.$setupKey, ['revision' => 0, 'name' => 'Gold breakout'])->assertSuccessful();
        $this->putJson('/api/gold-weekly-review/'.$week, ['revision' => 0, 'went_well' => 'Gold discipline'])->assertSuccessful();
        $this->withHeader('X-Metal-Instrument', 'silver100');
        $this->getJson('/api/gold-playbook')->assertJsonCount(0, 'data');
        $this->getJson('/api/gold-weekly-review/'.$week)->assertJsonPath('data.went_well', null);
        $this->putJson('/api/gold-weekly-review/'.$week, ['revision' => 0, 'went_well' => 'Silver discipline'])->assertSuccessful();
        $this->withHeader('X-Metal-Instrument', 'gold_petal');
        $this->getJson('/api/gold-playbook')->assertJsonCount(1, 'data');
        $this->getJson('/api/gold-weekly-review/'.$week)->assertJsonPath('data.went_well', 'Gold discipline');
    }
}
