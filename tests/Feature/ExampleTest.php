<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Halaman beranda publik ('/') memakai shell landing (public-home).
 *
 * Sebelum 2026-09-28 rute '/' mengalihkan (302) ke halaman jumatan; setelah
 * redesign landing, rute ini MELAYANI halaman (200). Tes diselaraskan dan
 * sekaligus mengunci isi penting beranda supaya regresi cepat ketahuan.
 */
class ExampleTest extends TestCase
{
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('DKM', false);
        $response->assertSee('Masjid', false);
    }
}
