<?php

namespace Tests\Feature;

use App\Livewire\CustomerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProfileMenuTest extends TestCase
{
      use RefreshDatabase;

      private function user(string $role = 'customer'): User
      {
            return User::create(['name' => 'Budi Santoso', 'phone' => '081355550' . ($role === 'admin' ? '202' : '101'), 'password' => 'Rahasia-Panjang-123', 'role' => $role]);
      }

      public function test_account_page_links_to_a_separate_profile_page(): void
      {
            $html = $this->actingAs($this->user())->get('/akun')->assertOk()->getContent();

            $this->assertStringContainsString('href="' . route('customer.profile') . '"', $html);
            $this->assertStringContainsString('Lihat dan ubah profil', $html);
            $this->assertStringContainsString('Riwayat pesanan', $html);
            // Formulir tidak lagi ada di halaman Akun
            $this->assertStringNotContainsString('Ubah password</h2>', $html);
            $this->assertStringNotContainsString('updateProfile', $html);
      }

      public function test_profile_page_holds_personal_data_and_password_forms_and_keeps_the_nav(): void
      {
            $html = $this->actingAs($this->user())->get('/akun/profil')->assertOk()->getContent();

            $this->assertStringContainsString('Profil saya', $html);
            $this->assertStringContainsString('Data diri</h2>', $html);
            $this->assertStringContainsString('Ubah password</h2>', $html);
            $this->assertStringContainsString('href="' . route('customer.account') . '"', $html); // tombol kembali
            $this->assertStringContainsString('aria-label="Navigasi utama"', $html);
      }

      public function test_guest_is_sent_to_login_from_profile_page(): void
      {
            $this->get('/akun/profil')->assertRedirect();
      }

      public function test_profile_update_and_password_change_still_work(): void
      {
            $user = $this->user();

            Livewire::actingAs($user)->test(CustomerProfile::class)
                  ->set('name', 'Budi Baru')
                  ->call('updateProfile')
                  ->assertHasNoErrors();

            $this->assertSame('Budi Baru', $user->fresh()->name);

            Livewire::actingAs($user)->test(CustomerProfile::class)
                  ->set('current_password', 'salah-banget')
                  ->set('new_password', 'PasswordBaru-123')
                  ->set('new_password_confirmation', 'PasswordBaru-123')
                  ->call('updatePassword')
                  ->assertHasErrors('current_password');
      }

      public function test_admin_settings_page_groups_account_forms_under_profile_card(): void
      {
            $admin = $this->user('admin');

            $html = $this->actingAs($admin)->get(route('admin.settings'))->assertOk()->getContent();

            $panelAt = strpos($html, 'id="profile-panel"');
            $this->assertNotFalse($panelAt);
            $this->assertGreaterThan($panelAt, strpos($html, 'updateAdminProfile'));
            $this->assertGreaterThan($panelAt, strpos($html, 'Ubah password'));
            $this->assertStringContainsString('Informasi warung', $html);
      }
}