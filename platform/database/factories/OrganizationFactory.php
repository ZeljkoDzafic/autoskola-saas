<?php

namespace Database\Factories;

use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrganizationFactory extends Factory
{
    protected $model = Organization::class;

    public function definition(): array
    {
        return [
            'legal_name' => fake()->company().' autoškola d.o.o.',
            'public_name' => fake()->company().' autoškola',
            'country_code' => 'BA',
            'subdivision_code' => null,
            'status' => 'active',
        ];
    }
}
