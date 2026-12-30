<?php

namespace App\Http\Controllers;

use App\Models\TradeInPhoto;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TradeInPhotoController extends Controller
{
    public function __invoke(TradeInPhoto $photo): StreamedResponse
    {
        Gate::authorize('view', $photo->request);
        abort_unless(Storage::disk(TradeInPhoto::DISK)->exists($photo->path), 404);

        return Storage::disk(TradeInPhoto::DISK)->response($photo->path, "photo-{$photo->id}.jpg", [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
