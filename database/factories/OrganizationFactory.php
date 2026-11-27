<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Organization> */
class OrganizationFactory extends Factory
{
    protected $model = \App\Models\Organization::class;

    public function definition(): array
    {
        $name = fake()->company();

        return [
            'name'         => $name,
            'slug'         => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'owner_id'     => User::factory(),
            'industry'     => fake()->randomElement(['Retail', 'Logistics', 'Healthcare', 'Energy', 'Media']),
            'company_size' => fake()->randomElement(['1-10', '11-50', '51-200', '201-1000', '1000+']),
            'country_code' => 'US',
            'timezone'     => 'UTC',
            'currency'     => 'USD',
        ];
    }
}
