<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Plan> */
class PlanFactory extends Factory
{
    protected $model = \App\Models\Plan::class;

    public function definition(): array
    {
        $name = fake()->unique()->word();
        $monthly = fake()->randomElement([29, 49, 99, 149, 299, 449]);

        return [
            'name'          => Str::title($name),
            'slug'          => Str::slug($name),
            'headline'      => fake()->sentence(8),
            'monthly_price' => $monthly,
            'yearly_price'  => round($monthly * 12 * 0.8),
            'currency'      => 'USD',
            'trial_days'    => 14,
            'is_public'     => true,
            'is_active'     => true,
        ];
    }
}
