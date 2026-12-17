<?php

use App\Http\Controllers\AiWeeklyReviewController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GoldAnalysisImageController;
use App\Http\Controllers\GoldAnalysisResetController;
use App\Http\Controllers\GoldCalendarController;
use App\Http\Controllers\GoldDashboardController;
use App\Http\Controllers\GoldJournalController;
use App\Http\Controllers\GoldPlaybookController;
use App\Http\Controllers\GoldPostmarketController;
use App\Http\Controllers\GoldPremarketController;
use App\Http\Controllers\GoldPremarketImageController;
use App\Http\Controllers\GoldTradingPlanController;
use App\Http\Controllers\GoldWeeklyReviewController;
use App\Http\Controllers\PersonalNoteController;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;

Route::get('/health', function (): JsonResponse {
    return response()->json([
        'status' => 'ok',
        'application' => config('app.name'),
    ]);
});

Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/ai-weekly-reviews/{week}', [AiWeeklyReviewController::class, 'index']);
    Route::post('/ai-weekly-reviews/{week}', [AiWeeklyReviewController::class, 'store']);
    Route::get('/ai-weekly-reviews/{week}/generations/{id}', [AiWeeklyReviewController::class, 'show']);
    Route::get('/gold-dashboard/{date}', [GoldDashboardController::class, 'show']);
    Route::get('/notes', [PersonalNoteController::class, 'index']);
    Route::get('/notes/{key}', [PersonalNoteController::class, 'show']);
    Route::put('/notes/{key}', [PersonalNoteController::class, 'update']);
    Route::delete('/notes/{key}', [PersonalNoteController::class, 'destroy']);
    Route::post('/notes/{key}/restore', [PersonalNoteController::class, 'restore']);
    Route::get('/gold-weekly-review/{week}/report', [GoldWeeklyReviewController::class, 'report']);
    Route::get('/gold-weekly-review/{week}', [GoldWeeklyReviewController::class, 'show']);
    Route::put('/gold-weekly-review/{week}', [GoldWeeklyReviewController::class, 'update']);
    Route::get('/gold-playbook', [GoldPlaybookController::class, 'index']);
    Route::get('/gold-playbook/{key}', [GoldPlaybookController::class, 'show']);
    Route::put('/gold-playbook/{key}', [GoldPlaybookController::class, 'update']);
    Route::delete('/gold-playbook/{key}', [GoldPlaybookController::class, 'destroy']);
    Route::get('/gold-calendar/{month}', [GoldCalendarController::class, 'index']);
    Route::get('/gold-trade-history', [GoldJournalController::class, 'history']);
    Route::get('/gold-journal/{date}', [GoldJournalController::class, 'index']);
    Route::get('/gold-journal/{date}/trades/{key}', [GoldJournalController::class, 'show']);
    Route::put('/gold-journal/{date}/trades/{key}', [GoldJournalController::class, 'update']);
    Route::delete('/gold-journal/{date}/trades/{key}', [GoldJournalController::class, 'destroy']);
    Route::get('/gold-trading-plan/{date}', [GoldTradingPlanController::class, 'show']);
    Route::delete('/gold-analysis/{date}', [GoldAnalysisResetController::class, 'destroy']);
    Route::put('/gold-trading-plan/{date}', [GoldTradingPlanController::class, 'update']);
    Route::get('/gold-postmarket/{date}', [GoldPostmarketController::class, 'show']);
    Route::put('/gold-postmarket/{date}', [GoldPostmarketController::class, 'update']);
    Route::get('/gold-analysis-images/{image}', [GoldAnalysisImageController::class, 'show']);
    Route::get('/gold-premarket/{date}', [GoldPremarketController::class, 'show']);
    Route::put('/gold-premarket/{date}', [GoldPremarketController::class, 'update']);
    Route::get('/gold-premarket-images/{image}', [GoldPremarketImageController::class, 'show']);

    Route::get('/user', function (Request $request): JsonResponse {
        return UserResource::make($request->user())
            ->response()
            ->setStatusCode(Response::HTTP_OK);
    });

    Route::post('/logout', [AuthController::class, 'logout']);
});
