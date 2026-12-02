<?php

namespace Database\Factories;

use App\Models\Institute;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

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
        // A real user always belongs to an institute; auth/profile tests must
        // exercise the same tenant context as production accounts.
        $institute = Institute::create([
            'name' => fake()->company(),
            'code' => 'FAC-'.Str::upper(Str::random(8)),
            'mobile' => fake()->numerify('017########'),
            'email' => fake()->unique()->safeEmail(),
            'status' => 'active',
        ]);

        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'institute_id' => $institute->id,
            // Least privilege by default; tests that need an owner use
            // User::forceCreate([... 'role' => 'admin']).
            'role' => 'staff',
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
