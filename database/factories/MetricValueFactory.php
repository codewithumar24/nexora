<?php

namespace Database\Factories;

use App\Models\Metric;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\MetricValue> */
class MetricValueFactory extends Factory
{
    protected $model = \App\Models\MetricValue::class;

    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'metric_id'       => Metric::factory(),
            'recorded_on'     => fake()->dateTimeBetween('-90 days', 'now')->format('Y-m-d'),
            'value'           => fake()->randomFloat(2, 100, 50000),
            'segment'         => null,
        ];
    }
}
