<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\DemoMailGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_banner_is_visible_in_all_three_layouts(): void
    {
        config(['demo.enabled' => true]);

        $this->get('/')->assertOk()->assertSee('Demo environment, sample data');
        $this->get('/login')->assertOk()->assertSee('Demo environment, sample data');

        $this->actingAs(User::factory()->create())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Demo environment, sample data');
    }

    public function test_demo_banner_is_absent_when_demo_mode_is_unset(): void
    {
        config(['demo.enabled' => false]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Demo environment, sample data');
    }

    public function test_demo_sends_noindex_headers_on_every_layout(): void
    {
        config(['demo.enabled' => true]);

        $this->get('/')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/login')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $this->actingAs(User::factory()->create())
            ->get('/dashboard')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_noindex_header_is_absent_when_demo_mode_is_unset(): void
    {
        config(['demo.enabled' => false]);

        $this->get('/')
            ->assertOk()
            ->assertHeaderMissing('X-Robots-Tag');
    }

    public function test_demo_robots_txt_disallows_everything(): void
    {
        config(['demo.enabled' => true]);

        $this->get(route('robots.txt'))
            ->assertOk()
            ->assertSee('Disallow: /')
            ->assertDontSee('Disallow: /dashboard');
    }

    public function test_robots_txt_is_unchanged_when_demo_mode_is_unset(): void
    {
        config(['demo.enabled' => false]);

        $content = $this->get(route('robots.txt'))
            ->assertOk()
            ->assertSee('Disallow: /dashboard')
            ->getContent();

        $this->assertStringNotContainsString("Disallow: /\n", (string) $content);
    }

    public function test_mail_guard_forces_log_transport_on_demo_without_explicit_mail(): void
    {
        config([
            'demo.enabled' => true,
            'demo.mail_enabled' => false,
            'mail.default' => 'smtp',
        ]);

        DemoMailGuard::apply();

        $this->assertSame('log', config('mail.default'));
        $this->assertFalse(DemoMailGuard::outboundAllowed());
    }

    public function test_mail_guard_keeps_explicitly_configured_transport(): void
    {
        config([
            'demo.enabled' => true,
            'demo.mail_enabled' => true,
            'mail.default' => 'smtp',
        ]);

        DemoMailGuard::apply();

        $this->assertSame('smtp', config('mail.default'));
        $this->assertTrue(DemoMailGuard::outboundAllowed());
    }

    public function test_mail_guard_does_nothing_outside_demo(): void
    {
        config([
            'demo.enabled' => false,
            'demo.mail_enabled' => false,
            'mail.default' => 'smtp',
        ]);

        DemoMailGuard::apply();

        $this->assertSame('smtp', config('mail.default'));
        $this->assertTrue(DemoMailGuard::outboundAllowed());
    }

    public function test_smtp_timeout_is_short_for_sync_delivery(): void
    {
        $this->assertSame(10, config('mail.mailers.smtp.timeout'));
    }
}
