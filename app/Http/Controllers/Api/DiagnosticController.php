<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\DiagnosticImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;

class DiagnosticController extends Controller
{
    /** Used in storage paths, so nothing but letters, digits and dashes. */
    private const DEVICE_ID_RULES = ['required', 'string', 'regex:/\A[A-Za-z0-9-]{8,64}\z/'];

    private const MAX_IMAGES = 8;

    public function storeHardware(Request $request)
    {
        $validated = $request->validate([
            'device_id' => self::DEVICE_ID_RULES,
            'timestamp' => 'nullable|date',
            'summary' => 'nullable|array',
            'battery' => 'nullable|array',
            'display' => 'nullable|array',
            'components' => 'nullable|array',
        ]);

        $device = \App\Models\DiagnosticDevice::firstOrCreate(
            ['uuid' => $validated['device_id']]
        );

        $report = \App\Models\HardwareReport::create([
            'diagnostic_device_id' => $device->id,
            'timestamp' => $validated['timestamp'] ?? now(),
            'overall_status' => $validated['summary']['overallStatus'] ?? null,
            'battery_health' => $validated['summary']['batteryHealth'] ?? null,
            'cycle_count' => $validated['summary']['cycleCount'] ?? null,
            'summary' => $validated['summary'] ?? null,
            'battery_data' => $validated['battery'] ?? null,
            'display_data' => $validated['display'] ?? null,
            'components_data' => $validated['components'] ?? null,
        ]);

        return response()->json(['message' => 'Hardware report saved successfully', 'report_id' => $report->id], 201);
    }

    public function storeCosmetic(Request $request)
    {
        $validated = $request->validate([
            'device_id' => self::DEVICE_ID_RULES,
            'timestamp' => 'nullable|date',
            'grade' => 'nullable|string',
            'label' => 'nullable|string',
            'color' => 'nullable|string',
            'description' => 'nullable|string',
            'overall_score' => 'nullable|numeric',
            'total_defects' => 'nullable|integer',
            'defect_summary' => 'nullable|array',
            'image_scores' => 'nullable|array',
            'images' => ['nullable', 'array', 'max:' . self::MAX_IMAGES],
            'images.*' => ['required', 'string', 'max:' . DiagnosticImage::MAX_ENCODED_LENGTH],
        ]);

        // Every image is checked before anything is stored, so one bad image rejects the whole report.
        $images = $this->readImages($validated['images'] ?? []);

        $device = \App\Models\DiagnosticDevice::firstOrCreate(
            ['uuid' => $validated['device_id']]
        );

        $savedImages = [];
        foreach ($images as $view => $image) {
            // The random part keeps two reports in the same second from overwriting each other.
            $imageName = 'cosmetic/' . $device->uuid . '/' . time() . '_' . $view . '_' . Str::lower(Str::random(12)) . '.' . $image->extension;

            if (! Storage::disk('public')->put($imageName, $image->contents)) {
                throw new RuntimeException('Could not store a cosmetic report image.');
            }

            $savedImages[$view] = Storage::url($imageName);
        }

        $report = \App\Models\CosmeticReport::create([
            'diagnostic_device_id' => $device->id,
            'timestamp' => $validated['timestamp'] ?? now(),
            'grade' => $validated['grade'] ?? null,
            'overall_score' => $validated['overall_score'] ?? null,
            'total_defects' => $validated['total_defects'] ?? null,
            'color' => $validated['color'] ?? null,
            'label' => $validated['label'] ?? null,
            'description' => $validated['description'] ?? null,
            'defect_summary' => $validated['defect_summary'] ?? null,
            'image_scores' => $validated['image_scores'] ?? null,
            'images' => $savedImages,
        ]);

        return response()->json(['message' => 'Cosmetic report saved successfully', 'report_id' => $report->id], 201);
    }

    /**
     * @param  array<array-key, string>  $images  base64 photos keyed by view name
     * @return array<array-key, DiagnosticImage>
     */
    private function readImages(array $images): array
    {
        foreach (array_keys($images) as $view) {
            if (! preg_match('/\A[a-z0-9_]{1,40}\z/', (string) $view)) {
                throw ValidationException::withMessages([
                    'images' => 'Image view names may only contain lowercase letters, digits and underscores.',
                ]);
            }
        }

        $clean = [];

        foreach ($images as $view => $data) {
            try {
                $clean[$view] = DiagnosticImage::fromBase64($data);
            } catch (InvalidArgumentException $e) {
                throw ValidationException::withMessages(["images.{$view}" => $e->getMessage()]);
            }
        }

        return $clean;
    }
}
