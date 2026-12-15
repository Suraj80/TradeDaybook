<?php

namespace App\Http\Controllers;

use App\GoldWeeklyReport;
use App\Http\Requests\SaveGoldWeeklyReviewRequest;
use App\Http\Resources\GoldWeeklyReviewResource;
use App\Models\GoldWeeklyReview;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GoldWeeklyReviewController extends Controller
{
    public function show(Request $request, string $week): GoldWeeklyReviewResource
    {
        $this->validateWeek($week);
        $attributes = ['user_id' => $request->user()->id, 'week_start' => $week];

        return GoldWeeklyReviewResource::make(GoldWeeklyReview::query()->where($attributes)->first() ?? new GoldWeeklyReview($attributes));
    }

    public function update(SaveGoldWeeklyReviewRequest $request, string $week): GoldWeeklyReviewResource
    {
        $this->validateWeek($week);
        $review = DB::transaction(function () use ($request, $week): GoldWeeklyReview {
            User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $attributes = ['user_id' => $request->user()->id, 'week_start' => $week];
            $review = GoldWeeklyReview::query()->where($attributes)->first() ?? new GoldWeeklyReview($attributes);
            if (($review->revision ?? 0) !== $request->integer('revision')) {
                throw ValidationException::withMessages(['revision' => 'This review changed in another window. Reopen the week before saving.']);
            }
            $review->fill(array_replace(array_fill_keys(GoldWeeklyReview::FIELDS, null), $request->safe()->only(GoldWeeklyReview::FIELDS)));
            $review->revision = ($review->revision ?? 0) + 1;
            $review->save();

            return $review;
        });

        return GoldWeeklyReviewResource::make($review);
    }

    public function report(Request $request, string $week): JsonResponse
    {
        $start = $this->validateWeek($week);
        $filters = $request->validate(['session' => ['nullable', 'in:Morning,Europe open,US open,Unspecified'],
            'adherence' => ['nullable', 'in:Followed,Partially followed,Broke plan,Unplanned,Unrated'], 'setup' => ['nullable', 'string', 'max:150']]);

        return response()->json(['data' => GoldWeeklyReport::build($request->user()->id, $start, $filters)]);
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
