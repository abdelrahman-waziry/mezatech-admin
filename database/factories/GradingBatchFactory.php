<?php

namespace Database\Factories;

use App\Models\GradingBatch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GradingBatch>
 */
class GradingBatchFactory extends Factory
{
    public function definition(): array
    {
        return [
            'created_by' => User::factory(),
            'provider' => 'fake',
            'model_version' => 'fake-1',
            'prompt_version' => '1',
            'total' => 1,
        ];
    }
}
