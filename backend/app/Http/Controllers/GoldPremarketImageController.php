<?php

namespace App\Http\Controllers;

use App\Models\GoldPremarket;
use App\Models\GoldPremarketImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class GoldPremarketImageController extends Controller
{
    public function show(Request $request, string $image): BinaryFileResponse
    {
        $record = GoldPremarketImage::query()->whereIn('gold_premarket_id', GoldPremarket::query()
            ->where('user_id', $request->user()->id)->select('id'))->findOrFail($image);
        abort_unless(Storage::disk('local')->exists($record->path), 404);

        return response()->file(Storage::disk('local')->path($record->path), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
