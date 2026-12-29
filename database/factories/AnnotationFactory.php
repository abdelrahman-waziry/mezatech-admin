<?php

namespace Database\Factories;

use App\Models\Annotation;
use App\Models\AnnotationSet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Annotation>
 */
class AnnotationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'annotation_set_id' => AnnotationSet::factory(),
            'defect_type' => fake()->randomElement(array_keys(config('grading.defect_types'))),
            'x' => fake()->randomFloat(4, 0, 0.7),
            'y' => fake()->randomFloat(4, 0, 0.7),
            'width' => fake()->randomFloat(4, 0.01, 0.3),
            'height' => fake()->randomFloat(4, 0.01, 0.3),
            'confidence' => fake()->randomFloat(3, 0, 1),
        ];
    }
}
