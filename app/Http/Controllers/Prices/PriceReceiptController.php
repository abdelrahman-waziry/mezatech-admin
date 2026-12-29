<?php

namespace App\Http\Controllers\Prices;

use App\Http\Controllers\Controller;
use App\Models\PriceObservation;
use App\Services\Prices\ReceiptStore;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PriceReceiptController extends Controller
{
    public function __invoke(PriceObservation $price): StreamedResponse
    {
        Gate::authorize('view', $price);
        $disk = Storage::disk(ReceiptStore::DISK);
        abort_unless($price->receipt_path !== null && $disk->exists($price->receipt_path), 404);

        return $disk->response($price->receipt_path, null, [
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
