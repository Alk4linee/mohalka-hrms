<?php

namespace Database\Factories;

use App\Enums\ContractType;
use App\Enums\Education;
use App\Enums\EmploymentStatus;
use App\Enums\Gender;
use App\Models\Employee;
use App\Models\Position;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $gender = fake()->randomElement(Gender::cases());

        return [
            'nip' => 'MHK'.fake()->unique()->numerify('#######'),
            'full_name' => fake()->name($gender === Gender::Male ? 'male' : 'female'),
            'gender' => $gender,
            'birth_place' => fake()->city(),
            'birth_date' => fake()->dateTimeBetween('-50 years', '-21 years'),
            'address' => fake()->address(),
            'phone' => fake()->numerify('08##########'),
            'email' => fake()->unique()->safeEmail(),
            'position_id' => Position::factory(),
            'department_id' => fn (array $attributes) => Position::find($attributes['position_id'])->department_id,
            'join_date' => fake()->dateTimeBetween('-6 years', 'now'),
            'employment_status' => EmploymentStatus::Permanent,
            'contract_type' => ContractType::Pkwtt,
            'education' => fake()->randomElement(Education::cases()),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}
