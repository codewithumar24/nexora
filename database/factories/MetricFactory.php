<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Metric> */
class MetricFactory extends Factory
{
    protected $model = \App\Models\Metric::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'key'              => Str::snake($name),
            'name'             => Str::title($name),
            'category'         => fake()->randomElement(['finance', 'growth', 'sales', 'marketing']),
            'unit'             => fake()->randomElement(['currency', 'count', 'percent']),
            'aggregation'      => 'sum',
            'higher_is_better' => true,
            'precision'        => 2,
        ];
    }
}
