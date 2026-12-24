<?php

namespace Database\Factories;

use App\Enums\DecisionSide;
use App\Models\Decision;
use App\Models\DecisionItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DecisionItem>
 */
class DecisionItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'decision_id' => Decision::factory(),
            'side' => DecisionSide::Pro,
            'title' => fake()->sentence(3),
        ];
    }
}
