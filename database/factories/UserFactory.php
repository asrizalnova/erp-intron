<?php

namespace Database\Factories;

use App\Models\Division;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'employee_number' => 'IGI-'.fake()->unique()->numberBetween(1000, 9999),
            'password' => 'password',
            'phone' => fake()->numerify('08##########'),
            'position' => fake()->jobTitle(),
            'role_id' => Role::where('is_superadmin', false)->inRandomOrder()->value('id'),
            'division_id' => Division::inRandomOrder()->value('id'),
            'is_active' => true,
            'joined_at' => fake()->dateTimeBetween('-3 years')->format('Y-m-d'),
            'email_verified_at' => now(),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => ['is_active' => false]);
    }
}
