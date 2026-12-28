<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NoFlashTest extends TestCase
{
    use RefreshDatabase;

    public function test_cart_drawer_follows_the_live_count_and_has_a_loading_placeholder(): void
    {
        $html = $this->get('/produk')->assertOk()->getContent();

        $this->assertStringContainsString('data-cart-drawer', $html);
        $this->assertStringContainsString('data-count="0"', $html);
        // "kosong" hanya tampil bila angka terbaru 0; saat angka > 0 tetapi isi belum datang, tampil kerangka muat
        $this->assertStringContainsString('x-show="$store.cart.n === 0"', $html);
        $this->assertStringContainsString('aria-label="Memuat keranjang"', $html);
        $this->assertStringContainsString('skeleton', $html);
    }

    public function test_photo_viewer_places_the_track_on_the_tapped_photo_before_first_paint(): void
    {
        $html = $this->get('/produk')->assertOk()->getContent();

        $this->assertStringContainsString("-\$store.photo.index * 100", $html);
    }
}