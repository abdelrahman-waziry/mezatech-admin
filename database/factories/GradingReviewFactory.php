<?php

namespace Database\Factories;

use App\Enums\Grading\ReviewOutcome;
use App\Models\AnnotationSet;
use App\Models\GradingReview;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An approval, with the human set it produced.
 *
 * @extends Factory<GradingReview>
 */
class GradingReviewFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reviewed_set_id' => AnnotationSet::factory()->state(['is_current' => false]),
            'grading_image_id' => fn (array $review) => AnnotationSet::findOrFail($review['reviewed_set_id'])->grading_image_id,
            'user_id' => User::factory(),
            'result_set_id' => fn (array $review) => AnnotationSet::factory()->human()->create([
                'grading_image_id' => $review['grading_image_id'],
                'parent_id' => $review['reviewed_set_id'],
                'created_by' => $review['user_id'],
            ])->id,
            'outcome' => ReviewOutcome::APPROVED,
            'seconds_spent' => fake()->numberBetween(2, 120),
        ];
    }

    public function skipped(string $reason = 'Blurred photo'): static
    {
        return $this->state([
            'result_set_id' => null,
            'outcome' => ReviewOutcome::SKIPPED,
            'skip_reason' => $reason,
        ]);
    }
}
