<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketingPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\CoreSeeder::class);
    }

    public static function publicRoutes(): array
    {
        return [
            'home'         => ['home'],
            'features'     => ['features'],
            'solutions'    => ['solutions'],
            'integrations' => ['integrations'],
            'pricing'      => ['pricing'],
            'about'        => ['about'],
            'careers'      => ['careers'],
            'blog'         => ['blog'],
            'contact'      => ['contact'],
        ];
    }

    /** @dataProvider publicRoutes */
    public function test_public_pages_render(string $name): void
    {
        $this->get(route($name))->assertOk();
    }

    public function test_the_contact_form_stores_a_message(): void
    {
        $this->post(route('contact.store'), [
            'name'    => 'Test Person',
            'email'   => 'test@example.com',
            'subject' => 'A question about pricing',
            'message' => 'This message is comfortably longer than the twenty character minimum.',
        ])->assertRedirect();

        $this->assertDatabaseHas('contact_messages', ['email' => 'test@example.com']);
    }

    public function test_the_honeypot_rejects_automated_submissions(): void
    {
        $this->post(route('contact.store'), [
            'name'    => 'Bot',
            'email'   => 'bot@example.com',
            'subject' => 'Buy things',
            'message' => 'This message is comfortably longer than the twenty character minimum.',
            'website' => 'http://spam.example.com',
        ])->assertSessionHasErrors('website');

        $this->assertDatabaseMissing('contact_messages', ['email' => 'bot@example.com']);
    }

    public function test_the_newsletter_accepts_a_subscription(): void
    {
        $this->post(route('subscribe'), ['email' => 'reader@example.com'])->assertRedirect();

        $this->assertDatabaseHas('newsletter_subscribers', ['email' => 'reader@example.com']);
    }

    public function test_the_language_switcher_changes_the_locale(): void
    {
        $this->get(route('locale.switch', 'fr'))->assertRedirect();

        $this->assertSame('fr', session('locale'));
    }
}
