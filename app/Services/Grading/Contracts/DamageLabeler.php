<?php

namespace App\Services\Grading\Contracts;

use App\Models\GradingImage;

interface DamageLabeler
{
    public function provider(): string;

    public function modelVersion(): string;

    public function promptVersion(): string;

    /**
     * Finds the damage in one photo. An empty list means no damage was found.
     *
     * The result is checked by MarkValidator before it is stored.
     *
     * @return list<array{defect_type: string, x: float, y: float, width: float, height: float, confidence: float, polygon?: list<array{float, float}>|null, note?: string|null}>
     */
    public function label(GradingImage $image): array;
}
