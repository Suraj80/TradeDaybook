<?php

namespace Tests\Feature;

use App\Models\GoldPremarket;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GoldPremarketTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['sanctum.stateful' => ['localhost:5173']]);
        $this->withHeader('Origin', 'http://localhost:5173');
    }

    public function test_unauthenticated_requests_return_401(): void
    {
        $this->getJson('/api/gold-premarket/2026-12-15')->assertUnauthorized();
        $this->putJson('/api/gold-premarket/2026-12-15', [])->assertUnauthorized();
    }

    public function test_opening_a_new_date_returns_an_empty_form_without_creating_a_record(): void
    {
        $this->actingAs(User::factory()->create());
        $this->getJson('/api/gold-premarket/2026-12-15')->assertOk()
            ->assertJsonPath('data.trading_date', '2026-12-15')
            ->assertJsonPath('data.saved_at', null)
            ->assertJsonPath('data.xauusd_direction', null);
        $this->assertDatabaseCount('gold_premarkets', 0);
    }

    public function test_partial_preparation_is_saved_and_restored(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->putJson('/api/gold-premarket/2026-12-15', [
            'xauusd_direction' => 'Up', 'dxy_direction' => 'Down', 'treasury_direction' => 'Sideways',
            'support_price' => '9000.1250', 'max_daily_loss' => '500.50', 'plan_notes' => 'Wait for the retest.',
        ])->assertCreated()->assertJsonPath('data.support_price', '9000.1250')
            ->assertJsonPath('data.max_daily_loss', '500.50')->assertJsonMissingPath('data.user_id');
        $this->getJson('/api/gold-premarket/2026-12-15')->assertOk()
            ->assertJsonPath('data.xauusd_direction', 'Up')
            ->assertJsonPath('data.dxy_direction', 'Down')
            ->assertJsonPath('data.treasury_direction', 'Sideways')
            ->assertJsonPath('data.plan_notes', 'Wait for the retest.');
        $this->assertDatabaseHas('gold_premarkets', ['user_id' => $user->id, 'trading_date' => '2026-12-15', 'plan_notes' => 'Wait for the retest.']);
    }

    public function test_saving_again_updates_one_record_and_allows_clearing_fields(): void
    {
        $user = User::factory()->create();
        GoldPremarket::factory()->create(['user_id' => $user, 'trading_date' => '2026-12-15', 'plan_notes' => 'Old plan', 'bias' => 'Bullish']);
        $this->actingAs($user);
        $this->putJson('/api/gold-premarket/2026-12-15', ['bias' => 'Neutral', 'plan_notes' => ''])
            ->assertOk()->assertJsonPath('data.bias', 'Neutral')->assertJsonPath('data.plan_notes', null);
        $this->assertDatabaseCount('gold_premarkets', 1);
        $this->getJson('/api/gold-premarket/2026-12-15')->assertJsonPath('data.plan_notes', null);
    }

    public function test_different_trading_dates_remain_independent(): void
    {
        $user = User::factory()->create();
        GoldPremarket::factory()->create(['user_id' => $user, 'trading_date' => '2026-12-14', 'decision' => 'Skip']);
        $this->actingAs($user);
        $this->putJson('/api/gold-premarket/2026-12-15', ['decision' => 'Trade'])->assertCreated();
        $this->getJson('/api/gold-premarket/2026-12-14')->assertJsonPath('data.decision', 'Skip');
        $this->getJson('/api/gold-premarket/2026-12-15')->assertJsonPath('data.decision', 'Trade');
        $this->assertDatabaseCount('gold_premarkets', 2);
    }

    public function test_other_accounts_cannot_read_or_replace_an_owners_form(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        GoldPremarket::factory()->create(['user_id' => $owner, 'trading_date' => '2026-12-15', 'plan_notes' => 'Private plan']);
        $this->actingAs($other);
        $this->getJson('/api/gold-premarket/2026-12-15')->assertJsonPath('data.plan_notes', null);
        $this->putJson('/api/gold-premarket/2026-12-15', [
            'user_id' => $owner->id, 'trading_date' => '2026-12-14', 'plan_notes' => 'Other plan',
        ])->assertCreated()->assertJsonPath('data.trading_date', '2026-12-15');
        $this->assertDatabaseHas('gold_premarkets', ['user_id' => $owner->id, 'plan_notes' => 'Private plan']);
        $this->assertDatabaseHas('gold_premarkets', ['user_id' => $other->id, 'trading_date' => '2026-12-15', 'plan_notes' => 'Other plan']);
    }

    public function test_saved_timestamp_is_returned_in_utc_for_ist_display(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 15)->setTime(4, 30, 0));
        $this->actingAs(User::factory()->create());
        $this->putJson('/api/gold-premarket/2026-12-15', ['decision' => 'Wait'])
            ->assertCreated()->assertJsonPath('data.saved_at', '2026-12-15T04:30:00.000000Z');
    }

    public function test_invalid_dates_return_422_without_saving(): void
    {
        $this->actingAs(User::factory()->create());
        $this->getJson('/api/gold-premarket/2026-02-30')->assertUnprocessable()->assertJsonValidationErrors('trading_date');
        $this->putJson('/api/gold-premarket/not-a-date', [])->assertUnprocessable()->assertJsonValidationErrors('trading_date');
        $this->assertDatabaseCount('gold_premarkets', 0);
    }

    #[DataProvider('invalidFields')]
    public function test_invalid_fields_return_422_and_preserve_the_saved_form(string $field, mixed $value): void
    {
        $user = User::factory()->create();
        GoldPremarket::factory()->create(['user_id' => $user, 'trading_date' => '2026-12-15', 'plan_notes' => 'Keep this plan']);
        $this->actingAs($user);
        $this->putJson('/api/gold-premarket/2026-12-15', [$field => $value])
            ->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertDatabaseHas('gold_premarkets', ['user_id' => $user->id, 'plan_notes' => 'Keep this plan']);
    }

    public static function invalidFields(): array
    {
        return [
            'XAUUSD direction' => ['xauusd_direction', 'Unknown'],
            'DXY direction' => ['dxy_direction', 'Unknown'],
            'Treasury direction' => ['treasury_direction', 'Unknown'],
            'bias' => ['bias', 'Unknown'],
            'decision' => ['decision', 'Unknown'],
            'negative support' => ['support_price', '-1'],
            'negative resistance' => ['resistance_price', '-1'],
            'excess price precision' => ['support_price', '1.12345'],
            'negative loss limit' => ['max_daily_loss', '-1'],
            'excess currency precision' => ['max_daily_loss', '1.001'],
            'zero lots' => ['max_lots', 0],
            'fractional lots' => ['max_lots', '1.5'],
            'plan notes too long' => ['plan_notes', str_repeat('x', 5001)],
            'event notes too long' => ['events_notes', str_repeat('x', 5001)],
        ];
    }
}
