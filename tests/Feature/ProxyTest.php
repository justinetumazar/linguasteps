<?php

namespace Tests\Feature;

use Tests\TestCase;

class ProxyTest extends TestCase
{
    public function test_links_use_https_behind_the_hosts_proxy(): void
    {
        // Render receives https, then passes the request to the app as plain http.
        $response = $this->get('http://linguasteps.test/', ['X-Forwarded-Proto' => 'https']);

        $response->assertOk();
        $this->assertSame('https://linguasteps.test/review', route('review'));
    }

    public function test_a_visitor_cannot_change_the_site_address_in_links(): void
    {
        $response = $this->get('http://linguasteps.test/', [
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'fake-site.test',
        ]);

        $response->assertOk();
        $this->assertSame('https://linguasteps.test/review', route('review'));
    }
}
