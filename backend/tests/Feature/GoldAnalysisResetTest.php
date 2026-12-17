<?php

namespace Tests\Feature;

use App\Models\GoldJournalTrade;
use App\Models\GoldPostmarket;
use App\Models\GoldPremarket;
use App\Models\GoldTradingPlan;
use App\Models\GoldTradingSetup;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GoldAnalysisResetTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_reset_requires_authentication_and_a_valid_date(): void
    {
        $this->deleteJson('/api/gold-analysis/2026-12-15')->assertUnauthorized();
        $this->actingAs(User::factory()->create());
        $this->deleteJson('/api/gold-analysis/not-a-date')->assertUnprocessable();
        $this->deleteJson('/api/gold-analysis/2026-12-15')->assertNoContent();
    }

    public function test_reset_deletes_only_selected_metal_analysis_and_its_images(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $date = '2026-12-15';
        $pre = GoldPremarket::factory()->create(['user_id' => $owner->id, 'trading_date' => $date, 'bias' => 'Bullish']);
        $plan = GoldTradingPlan::factory()->create(['user_id' => $owner->id, 'trading_date' => $date]);
        $setup = GoldTradingSetup::factory()->create(['gold_trading_plan_id' => $plan->id]);
        $post = GoldPostmarket::factory()->create(['user_id' => $owner->id, 'trading_date' => $date, 'review_notes' => 'Saved']);
        GoldJournalTrade::factory()->create(['user_id' => $owner->id, 'trading_date' => $date]);
        GoldPremarket::factory()->create(['user_id' => $owner->id, 'trading_date' => '2026-12-16']);
        GoldPremarket::factory()->create(['user_id' => $other->id, 'trading_date' => $date]);

        foreach (['premarket-plans/pre.png', 'gold-analysis/setup.png', 'gold-analysis/post.png'] as $path) {
            Storage::disk('local')->put($path, 'image');
        }
        $pre->images()->create(['path' => 'premarket-plans/pre.png', 'name' => 'pre.png', 'checksum' => hash('sha256', 'pre')]);
        $setup->images()->create(['path' => 'gold-analysis/setup.png', 'name' => 'setup.png', 'checksum' => hash('sha256', 'setup')]);
        $post->images()->create(['path' => 'gold-analysis/post.png', 'name' => 'post.png', 'checksum' => hash('sha256', 'post')]);

        $this->actingAs($owner)->withHeader('X-Metal-Instrument', 'silver100');
        $this->putJson('/api/gold-premarket/'.$date, ['xagusd_direction' => 'Up', 'dxy_direction' => 'Down'])->assertSuccessful();
        $this->withHeader('X-Metal-Instrument', 'gold_petal');
        $this->deleteJson('/api/gold-analysis/'.$date)->assertNoContent();

        $this->getJson('/api/gold-premarket/'.$date)->assertJsonPath('data.saved_at', null);
        $this->getJson('/api/gold-trading-plan/'.$date)->assertJsonCount(0, 'data.setups');
        $this->getJson('/api/gold-postmarket/'.$date)->assertJsonPath('data.saved_at', null);
        $this->getJson('/api/gold-journal/'.$date)->assertJsonCount(1, 'data.trades');
        $this->assertDatabaseMissing('gold_premarkets', ['id' => $pre->id]);
        $this->assertDatabaseMissing('gold_trading_plans', ['id' => $plan->id]);
        $this->assertDatabaseMissing('gold_postmarkets', ['id' => $post->id]);
        $this->assertDatabaseMissing('gold_trading_setups', ['id' => $setup->id]);
        $this->assertDatabaseHas('gold_premarkets', ['user_id' => $owner->id, 'trading_date' => '2026-12-16']);
        $this->assertDatabaseHas('gold_premarkets', ['user_id' => $other->id, 'trading_date' => $date]);
        $this->assertDatabaseHas('gold_premarkets', ['user_id' => $owner->id, 'trading_date' => $date, 'instrument' => 'silver100']);
        $this->assertDatabaseHas('metal_daily_contexts', ['user_id' => $owner->id, 'trading_date' => $date, 'dxy_direction' => 'Down']);
        Storage::disk('local')->assertMissing(['premarket-plans/pre.png', 'gold-analysis/setup.png', 'gold-analysis/post.png']);

        $this->withHeader('X-Metal-Instrument', 'silver100');
        $this->deleteJson('/api/gold-analysis/'.$date)->assertNoContent();
        $this->assertDatabaseHas('metal_daily_contexts', ['user_id' => $owner->id, 'trading_date' => $date]);
    }

    public function test_reset_clears_shared_context_when_no_other_metal_uses_the_day(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);
        $this->putJson('/api/gold-premarket/2026-12-15', ['dxy_direction' => 'Up'])->assertSuccessful();
        $this->deleteJson('/api/gold-analysis/2026-12-15')->assertNoContent();

        $this->assertDatabaseMissing('metal_daily_contexts', ['user_id' => $owner->id, 'trading_date' => '2026-12-15']);
        $this->getJson('/api/gold-premarket/2026-12-15')->assertJsonPath('data.dxy_direction', null);
    }
}
