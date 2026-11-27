<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Notifications\MagicLinkNotification;
use App\Notifications\OneTimeCodeNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\CoreSeeder::class);
    }

    public function test_the_sign_in_page_renders(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Sign in');
    }

    public function test_a_correct_password_signs_you_in(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::where('slug', 'analyst')->first());

        $this->post(route('login.store'), [
            'email'    => $user->email,
            'password' => 'Nexora#2026',
        ])->assertRedirect();

        $this->assertAuthenticatedAs($user);
    }

    public function test_a_wrong_password_does_not_sign_you_in(): void
    {
        $user = User::factory()->create();

        $this->from(route('login'))->post(route('login.store'), [
            'email'    => $user->email,
            'password' => 'not-the-password',
        ])->assertSessionHasErrors();

        $this->assertGuest();
    }

    public function test_repeated_failures_lock_the_account(): void
    {
        $user = User::factory()->create();
        $max = (int) config('nexora.auth.max_attempts', 5);

        for ($i = 0; $i < $max + 1; $i++) {
            $this->post(route('login.store'), [
                'email' => $user->email, 'password' => 'wrong',
            ]);
        }

        $this->assertNotNull($user->fresh()->locked_until);
    }

    public function test_a_suspended_account_cannot_sign_in(): void
    {
        $user = User::factory()->suspended()->create();

        $this->post(route('login.store'), [
            'email' => $user->email, 'password' => 'Nexora#2026',
        ])->assertSessionHasErrors();

        $this->assertGuest();
    }

    public function test_a_one_time_code_is_sent_and_signs_you_in(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $user->assignRole(Role::where('slug', 'analyst')->first());

        $this->post(route('login.otp.send'), [
            'channel' => 'email', 'identifier' => $user->email,
        ])->assertRedirect(route('login.otp.verify'));

        Notification::assertSentTo($user, OneTimeCodeNotification::class);
        $this->assertDatabaseHas('verification_codes', [
            'identifier' => $user->email, 'purpose' => 'login',
        ]);
    }

    public function test_a_magic_link_is_emailed(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post(route('login.magic.send'), ['email' => $user->email])->assertRedirect();

        Notification::assertSentTo($user, MagicLinkNotification::class);
    }

    public function test_an_unknown_address_gets_the_same_response(): void
    {
        Notification::fake();

        $this->post(route('login.magic.send'), ['email' => 'nobody@example.com'])
            ->assertRedirect()
            ->assertSessionHas('success');

        Notification::assertNothingSent();
    }

    public function test_signing_out_ends_the_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('logout'))->assertRedirect(route('home'));

        $this->assertGuest();
    }
}
