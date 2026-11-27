<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User> */
class UserFactory extends Factory
{
    protected $model = \App\Models\User::class;

    public function definition(): array
    {
        return [
            'first_name'        => fake()->firstName(),
            'last_name'         => fake()->lastName(),
            'email'             => fake()->unique()->safeEmail(),
            'password'          => Hash::make('Nexora#2026'),
            'password_changed_at' => now(),
            'company'           => fake()->company(),
            'job_title'         => fake()->jobTitle(),
            'country_code'      => 'US',
            'timezone'          => 'UTC',
            'locale'            => 'en',
            'currency'          => 'USD',
            'status'            => 'active',
            'email_verified_at' => now(),
            'trial_ends_at'     => now()->addDays(14),
            'remember_token'    => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null, 'status' => 'pending']);
    }

    public function suspended(): static
    {
        return $this->state(fn () => [
            'status' => 'suspended',
            'suspension_reason' => 'Suspended during testing',
        ]);
    }

    public function withTwoFactor(): static
    {
        return $this->state(fn () => [
            'two_factor_enabled'      => true,
            'two_factor_channel'      => 'totp',
            'two_factor_secret'       => 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ]);
    }
}
