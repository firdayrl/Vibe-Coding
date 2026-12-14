<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'nim' => fake()->unique()->numerify('############'),
            'username' => null,
            'role' => 'mahasiswa',
            'password' => static::$password ??= Hash::make('password'),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'nim' => null,
            'username' => fake()->unique()->userName(),
            'role' => 'admin',
        ]);
    }

    public function panitia(): static
    {
        return $this->state(fn (array $attributes) => [
            'nim' => null,
            'username' => fake()->unique()->userName(),
            'role' => 'panitia',
        ]);
    }
}
