<?php

namespace Tests\Feature\Front;

use Tests\TestCase;

class SecurityHeadersViteTest extends TestCase
{
    protected function tearDown(): void
    {
        @unlink(public_path('hot'));
        parent::tearDown();
    }

    public function test_csp_autorise_le_serveur_vite_en_local(): void
    {
        $this->app['env'] = 'local';
        file_put_contents(public_path('hot'), 'http://127.0.0.1:5173');

        $csp = $this->get('/login')->headers->get('Content-Security-Policy');

        $this->assertStringContainsString('http://127.0.0.1:5173', $csp);
        $this->assertStringContainsString('ws://127.0.0.1:5173', $csp);
    }

    public function test_csp_n_autorise_jamais_vite_en_production(): void
    {
        $this->app['env'] = 'production';
        file_put_contents(public_path('hot'), 'http://127.0.0.1:5173');

        $csp = $this->get('/login')->headers->get('Content-Security-Policy');

        $this->assertStringNotContainsString('5173', $csp);
    }
}
