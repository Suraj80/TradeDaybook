<?php

namespace Tests\Feature;

use App\AiWeeklyReviewGenerator;
use App\AiWeeklyReviewSnapshot;
use App\Jobs\GenerateAiWeeklyReview;
use App\Models\AiWeeklyReview;
use App\Models\GoldJournalTrade;
use App\Models\GoldWeeklyReview;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class AiWeeklyReviewTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.openai.key' => 'test-key', 'services.openai.review_model' => 'test-model']);
        Queue::fake();
    }

    private function sampleOutput(array $evidence = []): array
    {
        return ['summary' => 'One recorded trade.', 'strengths' => [['text' => 'Entry matched the plan.', 'evidence' => $evidence]],
            'patterns' => [], 'missing_evidence' => [], 'next_action' => 'Record the reason for each entry.'];
    }

    private function mockResponse(array $output): void
    {
        Http::fake(['https://api.openai.com/v1/responses' => Http::response(['status' => 'completed', 'output' => [
            ['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode($output)]]],
        ], 'usage' => ['input_tokens' => 200, 'output_tokens' => 90]], 200)]);
    }

    public function test_generation_requires_authentication_valid_week_and_server_configuration(): void
    {
        $this->postJson('/api/ai-weekly-reviews/2026-12-14', ['instrument' => 'gold_petal'])->assertUnauthorized();
        $this->actingAs(User::factory()->create());
        $this->postJson('/api/ai-weekly-reviews/2026-12-15', ['instrument' => 'gold_petal'])->assertUnprocessable();
        $this->postJson('/api/ai-weekly-reviews/2026-12-14', ['instrument' => 'other'])->assertUnprocessable();
        config(['services.openai.key' => null]);
        $this->postJson('/api/ai-weekly-reviews/2026-12-14', ['instrument' => 'gold_petal'])->assertStatus(503);
    }

    public function test_generation_is_private_versioned_and_marks_changed_sources_outdated(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $trade = GoldJournalTrade::factory()->create(['user_id' => $owner->id, 'trading_date' => '2026-12-15', 'notes' => 'Followed the setup']);
        GoldWeeklyReview::factory()->create(['user_id' => $owner->id, 'week_start' => '2026-12-14', 'next_action' => 'Keep my own action']);
        $this->actingAs($owner);
        $first = $this->postJson('/api/ai-weekly-reviews/2026-12-14', ['instrument' => 'gold_petal'])->assertStatus(202)->json('data.id');
        $this->postJson('/api/ai-weekly-reviews/2026-12-14', ['instrument' => 'gold_petal'])->assertOk()->assertJsonPath('data.id', $first);
        Queue::assertPushed(GenerateAiWeeklyReview::class, 1);
        $evidence = [['instrument' => 'gold_petal', 'trading_date' => '2026-12-15', 'trade_key' => $trade->key]];
        $this->mockResponse($this->sampleOutput($evidence));
        (new GenerateAiWeeklyReview($first))->handle(new AiWeeklyReviewGenerator);
        $this->getJson('/api/ai-weekly-reviews/2026-12-14?instrument=gold_petal')->assertOk()
            ->assertJsonPath('data.latest.output.strengths.0.evidence.0.trade_key', $trade->key)
            ->assertJsonPath('data.latest.outdated', false);
        Http::assertSent(fn ($request): bool => $request['store'] === false && $request['model'] === 'test-model');
        $this->assertDatabaseHas('gold_weekly_reviews', ['user_id' => $owner->id, 'next_action' => 'Keep my own action']);
        $this->actingAs($other);
        $this->getJson('/api/ai-weekly-reviews/2026-12-14/generations/'.$first.'?instrument=gold_petal')->assertNotFound();
        $this->actingAs($owner);
        $trade->notes = 'Revised note';
        $trade->save();
        $this->getJson('/api/ai-weekly-reviews/2026-12-14?instrument=gold_petal')->assertJsonPath('data.latest.outdated', true);
        $second = $this->postJson('/api/ai-weekly-reviews/2026-12-14', ['instrument' => 'gold_petal'])->assertStatus(202)->json('data.id');
        $this->assertNotSame($first, $second);
        $this->getJson('/api/ai-weekly-reviews/2026-12-14/generations/'.$first.'?instrument=gold_petal')->assertJsonPath('data.id', $first);
    }

    public function test_all_metals_snapshot_contains_both_and_rejects_invented_evidence(): void
    {
        $owner = User::factory()->create();
        $gold = GoldJournalTrade::factory()->create(['user_id' => $owner->id, 'trading_date' => '2026-12-15']);
        $silver = GoldJournalTrade::factory()->create(['user_id' => $owner->id, 'trading_date' => '2026-12-16']);
        DB::table('gold_journal_trades')->where('id', $silver->id)->update(['instrument' => 'silver100']);
        $snapshot = AiWeeklyReviewSnapshot::build($owner->id, CarbonImmutable::parse('2026-12-14', 'Asia/Kolkata'), 'all');
        $this->assertSame(2, $snapshot['summary']['trade_count']);
        $this->assertSame(['gold_petal', 'silver100'], array_column($snapshot['data']['trades'], 'instrument'));
        $this->assertSame($snapshot['hash'], AiWeeklyReviewSnapshot::build($owner->id, CarbonImmutable::parse('2026-12-14', 'Asia/Kolkata'), 'all')['hash']);
        $this->actingAs($owner);
        $id = $this->postJson('/api/ai-weekly-reviews/2026-12-14', ['instrument' => 'all'])->assertStatus(202)->json('data.id');
        $this->mockResponse($this->sampleOutput([['instrument' => 'silver100', 'trading_date' => '2026-12-16', 'trade_key' => (string) Str::uuid()]]));
        (new GenerateAiWeeklyReview($id))->handle(new AiWeeklyReviewGenerator);
        $this->assertDatabaseHas('ai_weekly_reviews', ['id' => $id, 'status' => 'failed', 'error_code' => 'generation_failed']);
        $retry = $this->postJson('/api/ai-weekly-reviews/2026-12-14', ['instrument' => 'all'])->assertStatus(202)->json('data.id');
        $this->assertDatabaseHas('ai_weekly_reviews', ['id' => $retry, 'status' => 'queued']);
        $this->assertNotSame($gold->key, $silver->key);
    }

    public function test_no_trade_week_can_generate_an_uncertain_review(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);
        $id = $this->postJson('/api/ai-weekly-reviews/2026-12-14', ['instrument' => 'gold_petal'])->assertStatus(202)->json('data.id');
        $this->mockResponse(['summary' => 'No journal records this week.', 'strengths' => [], 'patterns' => [],
            'missing_evidence' => ['No trades or plans saved.'], 'next_action' => 'Record the next trading day.']);
        (new GenerateAiWeeklyReview($id))->handle(new AiWeeklyReviewGenerator);
        $this->assertSame('succeeded', AiWeeklyReview::findOrFail($id)->status);
    }

    public function test_all_metals_generation_accepts_a_saved_silver_trade(): void
    {
        $owner = User::factory()->create();
        $silver = GoldJournalTrade::factory()->create(['user_id' => $owner->id, 'trading_date' => '2026-12-16']);
        DB::table('gold_journal_trades')->where('id', $silver->id)->update(['instrument' => 'silver100']);
        $this->actingAs($owner);
        $id = $this->postJson('/api/ai-weekly-reviews/2026-12-14', ['instrument' => 'all'])->assertStatus(202)->json('data.id');
        $this->mockResponse($this->sampleOutput([['instrument' => 'silver100', 'trading_date' => '2026-12-16', 'trade_key' => $silver->key]]));
        (new GenerateAiWeeklyReview($id))->handle(new AiWeeklyReviewGenerator);

        $this->getJson('/api/ai-weekly-reviews/2026-12-14?instrument=all')->assertJsonPath('data.latest.status', 'succeeded')
            ->assertJsonPath('data.latest.output.strengths.0.evidence.0.instrument', 'silver100');
    }

    public static function unsupportedEvidence(): array
    {
        return [
            'wrong metal' => ['silver100', '2026-12-15', null],
            'wrong date' => ['gold_petal', '2026-12-17', null],
            'invented trade' => ['gold_petal', '2026-12-15', '00000000-0000-4000-8000-000000000000'],
        ];
    }

    #[DataProvider('unsupportedEvidence')]
    public function test_evaluation_rejects_unsupported_citations(string $instrument, string $date, ?string $key): void
    {
        $owner = User::factory()->create();
        GoldJournalTrade::factory()->create(['user_id' => $owner->id, 'trading_date' => '2026-12-15']);
        $snapshot = AiWeeklyReviewSnapshot::build($owner->id, CarbonImmutable::parse('2026-12-14', 'Asia/Kolkata'), 'gold_petal');
        $this->expectException(RuntimeException::class);
        AiWeeklyReviewGenerator::validateOutput($this->sampleOutput([['instrument' => $instrument, 'trading_date' => $date, 'trade_key' => $key]]), $snapshot);
    }

    public function test_evaluation_rejects_a_behavioral_finding_without_evidence(): void
    {
        $owner = User::factory()->create();
        $snapshot = AiWeeklyReviewSnapshot::build($owner->id, CarbonImmutable::parse('2026-12-14', 'Asia/Kolkata'), 'gold_petal');
        $this->expectException(RuntimeException::class);
        AiWeeklyReviewGenerator::validateOutput($this->sampleOutput(), $snapshot);
    }

    public function test_regenerate_keeps_the_previous_successful_version(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);
        $first = $this->postJson('/api/ai-weekly-reviews/2026-12-14', ['instrument' => 'gold_petal'])->assertStatus(202)->json('data.id');
        $this->mockResponse(['summary' => 'No entries.', 'strengths' => [], 'patterns' => [], 'missing_evidence' => ['No records.'], 'next_action' => 'Record a plan.']);
        (new GenerateAiWeeklyReview($first))->handle(new AiWeeklyReviewGenerator);
        $this->postJson('/api/ai-weekly-reviews/2026-12-14', ['instrument' => 'gold_petal'])->assertOk()->assertJsonPath('data.id', $first);
        $second = $this->postJson('/api/ai-weekly-reviews/2026-12-14', ['instrument' => 'gold_petal', 'regenerate' => true])->assertStatus(202)->json('data.id');
        $this->assertNotSame($first, $second);
        $this->getJson('/api/ai-weekly-reviews/2026-12-14?instrument=gold_petal')->assertJsonCount(2, 'data.versions');
    }
}
