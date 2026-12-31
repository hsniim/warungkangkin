<?php

namespace Tests\Feature;

use App\Http\Middleware\UseCloudflareClientIp;
use App\Livewire\Auth\CustomerLogin;
use App\Livewire\Auth\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Symfony\Component\HttpFoundation\Request as SymfonyRequest;
use Tests\TestCase;

class LoginHardeningTest extends TestCase
{
      use RefreshDatabase;

      protected function tearDown(): void
      {
            SymfonyRequest::setTrustedProxies([], SymfonyRequest::HEADER_X_FORWARDED_FOR);
            parent::tearDown();
      }

      public function test_pembeli_dengan_banyak_akun_berbeda_dari_satu_ip_tetap_dibatasi(): void
      {
            config(['warung.login_max_failures_per_ip' => 3]);

            // Setiap percobaan memakai nomor berbeda, jadi batas per akun (5) tidak pernah tercapai
            foreach (['081200000001', '081200000002', '081200000003'] as $nomor) {
                  Livewire::test(CustomerLogin::class)
                        ->set('login_id', $nomor)->set('password', 'salah-semua')
                        ->call('authenticate')
                        ->assertHasErrors('login_id');
            }

            Livewire::test(CustomerLogin::class)
                  ->set('login_id', '081200000004')->set('password', 'salah-semua')
                  ->call('authenticate')
                  ->assertHasErrors('login_id')
                  ->assertSee('Terlalu banyak percobaan dari alamat ini');
      }

      public function test_login_admin_dibatasi_per_ip_saja(): void
      {
            config(['warung.login_max_failures_per_ip' => 2]);

            foreach (['a@contoh.test', 'b@contoh.test'] as $email) {
                  Livewire::test(Login::class)
                        ->set('login_id', $email)->set('password', 'salah-semua')
                        ->call('authenticate');
            }

            Livewire::test(Login::class)
                  ->set('login_id', 'c@contoh.test')->set('password', 'salah-semua')
                  ->call('authenticate')
                  ->assertSee('Terlalu banyak percobaan login dari alamat ini');
      }

      public function test_ip_asli_cloudflare_dipakai_hanya_dari_koneksi_loopback(): void
      {
            config(['warung.cloudflare_tunnel' => true]);
            SymfonyRequest::setTrustedProxies(['127.0.0.1'], SymfonyRequest::HEADER_X_FORWARDED_FOR);

            $buat = function (string $remote, string $cf): Request {
                  $r = Request::create('/', 'GET', [], [], [], ['REMOTE_ADDR' => $remote]);
                  $r->headers->set('CF-Connecting-IP', $cf);

                  return $r;
            };

            // Dari cloudflared lokal: IP pengunjung dipakai
            $req = $buat('127.0.0.1', '203.0.113.9');
            (new UseCloudflareClientIp())->handle($req, fn($r) => response('ok'));
            $this->assertSame('203.0.113.9', $req->ip());

            // Dari alamat luar: header dipalsukan, harus diabaikan
            $req = $buat('198.51.100.7', '203.0.113.9');
            (new UseCloudflareClientIp())->handle($req, fn($r) => response('ok'));
            $this->assertSame('198.51.100.7', $req->ip());

            // Header bukan IP yang sah: diabaikan
            $req = $buat('127.0.0.1', 'bukan-ip');
            (new UseCloudflareClientIp())->handle($req, fn($r) => response('ok'));
            $this->assertSame('127.0.0.1', $req->ip());
      }

      public function test_middleware_tidak_berbuat_apa_apa_bila_tidak_diaktifkan(): void
      {
            config(['warung.cloudflare_tunnel' => false]);
            SymfonyRequest::setTrustedProxies(['127.0.0.1'], SymfonyRequest::HEADER_X_FORWARDED_FOR);

            $req = Request::create('/', 'GET', [], [], [], ['REMOTE_ADDR' => '127.0.0.1']);
            $req->headers->set('CF-Connecting-IP', '203.0.113.9');
            (new UseCloudflareClientIp())->handle($req, fn($r) => response('ok'));

            $this->assertSame('127.0.0.1', $req->ip());
      }
}