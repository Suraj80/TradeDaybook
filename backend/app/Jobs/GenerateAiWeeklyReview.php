<?php

namespace App\Jobs;

use App\AiWeeklyReviewGenerator;
use App\Models\AiWeeklyReview;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class GenerateAiWeeklyReview implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $reviewId) {}

    public function handle(AiWeeklyReviewGenerator $generator): void
    {
        $review = AiWeeklyReview::query()->find($this->reviewId);
        if ($review === null || $review->status !== 'queued') {
            return;
        }
        $review->status = 'running';
        $review->save();
        $startedAt = microtime(true);
        try {
            $result = $generator->generate($review->source_snapshot, $review->model);
            $review->output = $result['output'];
            $review->input_tokens = $result['input_tokens'];
            $review->output_tokens = $result['output_tokens'];
            $review->error_code = null;
            $review->status = 'succeeded';
        } catch (Throwable) {
            $review->status = 'failed';
            $review->error_code = 'generation_failed';
        }
        $review->duration_ms = (int) round((microtime(true) - $startedAt) * 1000);
        $review->save();
    }
}
