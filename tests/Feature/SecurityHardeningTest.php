<?php

namespace Tests\Feature;

use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    public function test_debug_broadcast_endpoint_is_not_publicly_available(): void
    {
        $response = $this->get('/debug-broadcast');

        $this->assertNotSame(200, $response->getStatusCode());
        $this->assertStringNotContainsString('PusherBroadcaster', (string) $response->getContent());
        $this->assertStringNotContainsString('pusher_key', (string) $response->getContent());
    }

    public function test_language_switch_rejects_offsite_referer(): void
    {
        $response = $this->withHeader('Referer', 'https://attacker.example/phish')
            ->get('/language/en');

        $response->assertRedirect(route('home'));
        $this->assertStringNotContainsString('attacker.example', (string) $response->headers->get('Location'));
    }

    public function test_language_switch_allows_same_origin_referer(): void
    {
        $response = $this->withServerVariables(['HTTP_HOST' => 'edvoratech.com'])
            ->withHeader('Referer', 'https://edvoratech.com/courses?page=2')
            ->get('https://edvoratech.com/language/fa');

        $response->assertRedirect('https://edvoratech.com/courses?page=2');
    }

    public function test_public_metadata_does_not_leak_internal_details(): void
    {
        $sitemap = file_get_contents(public_path('sitemap.xml'));
        $this->assertStringNotContainsString('edvora-project.test', $sitemap);
        $this->assertStringContainsString('<loc>https://edvoratech.com</loc>', $sitemap);

        $robots = file_get_contents(public_path('robots.txt'));
        $this->assertStringNotContainsString('Disallow: /admin', $robots);
        $this->assertStringNotContainsString('Disallow: /api', $robots);
        $this->assertStringContainsString('Sitemap: https://edvoratech.com/sitemap.xml', $robots);

        $htaccess = file_get_contents(public_path('.htaccess'));
        $this->assertStringContainsString('^/build/(?:manifest', $htaccess);
    }
}
