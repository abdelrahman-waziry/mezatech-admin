<?php

namespace App\Http\Controllers\Grading;

use App\Enums\Grading\DatasetSplit;
use App\Http\Controllers\Controller;
use App\Services\Grading\DatasetFile;
use App\Services\Grading\LabelExport;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/** Hands the reviewed labels to the training project. Only reads, and never sends the photos themselves. */
class GradingExportController extends Controller
{
    /** The same labels as grading:export, as they are now. */
    public function labels(LabelExport $export): JsonResponse
    {
        try {
            ['coco' => $coco, 'summary' => $summary] = $export->collect([DatasetSplit::TRAIN, DatasetSplit::VAL]);
        } catch (RuntimeException $e) {
            return $this->answer(['message' => $e->getMessage()], 409);
        }

        Log::info('The grading labels were fetched.', ['data_version' => $summary['data_version'], 'photos' => $summary['photos']]);

        // The labels as text, because their version is the hash of exactly these characters.
        return $this->answer(['annotations' => DatasetFile::encode($coco), 'summary' => $summary]);
    }

    /** The newest list that grading:export-drawing wrote. Choosing photos stays a decision made on the server. */
    public function drawing(string $split): JsonResponse
    {
        $disk = Storage::disk(DatasetFile::DISK);
        // The names end in the date and time, so the last one is the newest.
        $folder = collect($disk->directories(DatasetFile::FOLDER))
            ->filter(fn (string $path): bool => str_starts_with(basename($path), "drawing-{$split}-") && $disk->exists("{$path}/to-draw.json"))
            ->sort()
            ->last();

        return $folder === null
            ? $this->answer(['message' => "No {$split} photos were chosen for drawing yet. Run grading:export-drawing on the server first."], 404)
            : $this->answer(['name' => basename($folder), 'to_draw' => $disk->get("{$folder}/to-draw.json")]);
    }

    /** @param  array<string, mixed>  $data */
    private function answer(array $data, int $status = 200): JsonResponse
    {
        return response()->json($data, $status, ['Cache-Control' => 'no-store, private']);
    }
}
