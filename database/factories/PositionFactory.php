<?php

namespace Database\Factories;

use App\Enums\PositionLevel;
use App\Models\Department;
use App\Models\Position;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Position>
 */
class PositionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'department_id' => Department::factory(),
            'name' => fake()->unique()->jobTitle(),
            'level' => PositionLevel::Staff,
            'description' => fake()->sentence(),
        ];
    }
}
