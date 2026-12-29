<?php

namespace App\Services\Prices;

use App\Support\DiagnosticImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class ReceiptStore
{
    public const DISK = 'price_receipts';

    /**
     * Stores a clean copy. The name comes from the content, so one receipt used for many prices is one file.
     *
     * @throws InvalidArgumentException when the photo is not acceptable
     */
    public function save(UploadedFile $photo): string
    {
        $image = DiagnosticImage::fromBase64(base64_encode($photo->get()));
        $path = hash('sha256', $image->contents).'.'.$image->extension;
        Storage::disk(self::DISK)->put($path, $image->contents);

        return $path;
    }
}
