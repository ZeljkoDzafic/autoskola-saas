<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'password_hash' => bcrypt('password'),
            'locale' => 'bs',
            'mfa_required' => false,
            'is_platform_admin' => false,
        ];
    }
}
