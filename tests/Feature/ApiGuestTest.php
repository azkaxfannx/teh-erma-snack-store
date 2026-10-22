<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Tamu yang membuka endpoint API tanpa header Accept JSON (perayap, browser) dapat 401 JSON, bukan 500. Dulu middleware
 * auth menghitung redirect ke route('login') yang tidak ada (panel memakai /admin/login), jadi yang terlempar
 * RouteNotFoundException sebelum handler sempat menjawab JSON (production 22 Okt 2026: /api/user 500).
 */
class ApiGuestTest extends TestCase
{
    public function test_api_tanpa_login_401_json_walau_tanpa_header_accept(): void
    {
        $this->get('/api/user')->assertUnauthorized()->assertExactJson(['message' => 'Unauthenticated.']);
        $this->getJson('/api/user')->assertUnauthorized();
    }
}
