<?php

namespace Database\Factories;

use App\Enums\Grading\AnnotationSource;
use App\Models\AnnotationSet;
use App\Models\GradingBatch;
use App\Models\GradingImage;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An AI set by default.
 *
 * @extends Factory<AnnotationSet>
 */
class AnnotationSetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'grading_image_id' => GradingImage::factory(),
            'grading_batch_id' => GradingBatch::factory(),
            'source' => AnnotationSource::AI,
            'is_current' => true,
        ];
    }

    public function human(): static
    {
        return $this->state([
            'grading_batch_id' => null,
            'source' => AnnotationSource::HUMAN,
            'created_by' => User::factory(),
        ]);
    }
}
