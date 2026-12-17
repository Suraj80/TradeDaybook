<?php

namespace App\Http\Controllers;

use App\AiWeeklyReviewGenerator;
use App\AiWeeklyReviewSnapshot;
use App\Jobs\GenerateAiWeeklyReview;
use App\Models\AiWeeklyReview;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class AiWeeklyReviewController extends Controller
{
    public function index(Request $request, string $week): JsonResponse
    {
        $start = $this->validateWeek($week);
        $instrument = $this->instrument($request);
        $owner = $request->user()->id;
        $snapshot = AiWeeklyReviewSnapshot::build($owner, $start, $instrument);
        $reviews = AiWeeklyReview::query()->where('user_id', $owner)->where('week_start', $week)->where('instrument', $instrument)
            ->orderByDesc('id')->limit(10)->get();
        if ($reviews->isNotEmpty()) {
            $this->markStalled($reviews->first());
        }

        return response()->json(['data' => [
            'latest' => $reviews->first() ? $this->serialize($reviews->first(), $snapshot['hash']) : null,
            'versions' => $reviews->map(fn (AiWeeklyReview $review): array => [
                'id' => $review->id, 'status' => $review->status, 'created_at' => $review->created_at->toISOString(),
            ]),
            'source_summary' => $snapshot['summary'],
            'configured' => filled(config('services.openai.key')),
        ]]);
    }

    public function store(Request $request, string $week): JsonResponse
    {
        $start = $this->validateWeek($week);
        $instrument = $this->instrument($request);
        $request->validate(['regenerate' => ['sometimes', 'boolean']]);
        abort_unless(filled(config('services.openai.key')), 503, 'AI review is not configured on this server.');
        $owner = $request->user()->id;
        $snapshot = AiWeeklyReviewSnapshot::build($owner, $start, $instrument);
        $new = false;
        $review = DB::transaction(function () use ($owner, $week, $instrument, $snapshot, $request, &$new): AiWeeklyReview {
            User::query()->whereKey($owner)->lockForUpdate()->firstOrFail();
            $latest = AiWeeklyReview::query()->where('user_id', $owner)->where('week_start', $week)->where('instrument', $instrument)->orderByDesc('id')->first();
            if ($latest !== null) {
                $this->markStalled($latest);
            }
            if ($latest !== null && in_array($latest->status, ['queued', 'running'], true)) {
                return $latest;
            }
            if ($latest !== null && $latest->source_hash === $snapshot['hash'] && $latest->status === 'succeeded' && ! $request->boolean('regenerate')) {
                return $latest;
            }
            $todayCount = AiWeeklyReview::query()->where('user_id', $owner)->where('created_at', '>=', now()->startOfDay())->count();
            if ($todayCount >= 20) {
                throw ValidationException::withMessages(['generation' => 'Daily AI review limit reached. Try again tomorrow.']);
            }
            $new = true;

            return AiWeeklyReview::query()->create([
                'user_id' => $owner, 'week_start' => $week, 'instrument' => $instrument, 'status' => 'queued',
                'source_hash' => $snapshot['hash'], 'source_snapshot' => $snapshot,
                'source_summary' => $snapshot['summary'], 'prompt_version' => AiWeeklyReviewGenerator::PROMPT_VERSION,
                'model' => config('services.openai.review_model'),
            ]);
        });
        if ($new) {
            try {
                GenerateAiWeeklyReview::dispatch($review->id);
            } catch (Throwable) {
                $review->update(['status' => 'failed', 'error_code' => 'queue_failed']);

                return response()->json(['message' => 'Could not queue the AI review. Please try again.'], 503);
            }
        }

        return response()->json(['data' => $this->serialize($review->refresh(), $snapshot['hash'])], $new ? 202 : 200);
    }

    public function show(Request $request, string $week, int $id): JsonResponse
    {
        $start = $this->validateWeek($week);
        $instrument = $this->instrument($request);
        $review = AiWeeklyReview::query()->where('user_id', $request->user()->id)->where('week_start', $week)
            ->where('instrument', $instrument)->findOrFail($id);
        $this->markStalled($review);
        $snapshot = AiWeeklyReviewSnapshot::build($request->user()->id, $start, $instrument);

        return response()->json(['data' => $this->serialize($review, $snapshot['hash'])]);
    }

    private function serialize(AiWeeklyReview $review, string $currentHash): array
    {
        return ['id' => $review->id, 'week_start' => $review->week_start, 'instrument' => $review->instrument,
            'status' => $review->status, 'outdated' => $review->source_hash !== $currentHash,
            'source_summary' => $review->source_summary, 'output' => $review->output,
            'error_code' => $review->error_code, 'created_at' => $review->created_at->toISOString()];
    }

    private function markStalled(AiWeeklyReview $review): void
    {
        if (in_array($review->status, ['queued', 'running'], true) && $review->updated_at->lessThan(now()->subMinutes(3))) {
            $review->status = 'failed';
            $review->error_code = 'generation_timeout';
            $review->save();
        }
    }

    private function instrument(Request $request): string
    {
        return $request->validate(['instrument' => ['required', 'in:gold_petal,silver100,all']])['instrument'];
    }

    private function validateWeek(string $week): CarbonImmutable
    {
        validator(['week_start' => $week], ['week_start' => ['required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:9999-12-25']])->validate();
        $start = CarbonImmutable::parse($week, 'Asia/Kolkata');
        if ($start->dayOfWeekIso !== 1) {
            throw ValidationException::withMessages(['week_start' => 'Select the Monday that starts the review week.']);
        }

        return $start;
    }
}
