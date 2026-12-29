<?php

namespace App\Http\Controllers\Grading;

use App\Exceptions\Grading\LabellingFailedException;
use App\Http\Controllers\Controller;
use App\Models\GradingImage;
use App\Services\Grading\PhotoCopies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Streams a small copy of a private photo to someone who may see it. The original is never sent. */
class GradingImageController extends Controller
{
    public function __invoke(Request $request, GradingImage $image, PhotoCopies $copies): StreamedResponse
    {
        Gate::authorize('view', $image);

        $size = $request->query('size', 'review');
        abort_unless(is_string($size) && array_key_exists($size, PhotoCopies::SIZES), 404);

        try {
            $path = $copies->path($image, $size);
        } catch (LabellingFailedException) {
            abort(404);
        }

        return Storage::disk('grading_derived')->response($path, "photo-{$image->id}.jpg", [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
