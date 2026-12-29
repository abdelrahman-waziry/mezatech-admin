<?php

namespace Database\Factories;

use App\Enums\Grading\DatasetSplit;
use App\Models\GradingImage;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GradingImage>
 */
class GradingImageFactory extends Factory
{
    public function definition(): array
    {
        $model = fake()->randomElement(['iphone-12', 'iphone-13', 'iphone-14']);
        $angle = fake()->randomElement(['front', 'back', 'left']);

        return [
            'disk' => 'grading',
            'path' => "{$model}/{$angle}/".fake()->unique()->uuid().'.jpg',
            'etag' => fake()->md5(),
            'bytes' => fake()->numberBetween(100_000, 5_000_000),
            'width' => 3000,
            'height' => 4000,
            'device_model' => $model,
            'angle' => $angle,
        ];
    }

    public function test(): static
    {
        return $this->state(['split' => DatasetSplit::TEST]);
    }

    public function train(): static
    {
        return $this->state(['split' => DatasetSplit::TRAIN]);
    }

    public function lockedBy(User $user): static
    {
        return $this->state(['locked_by' => $user->id, 'locked_until' => now()->addMinutes(10)]);
    }
}
