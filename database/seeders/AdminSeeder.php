<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Membuat akun admin pertama dari ADMIN_PHONE / ADMIN_PASSWORD (.env).
 * Aman dijalankan ulang: bila nomor itu sudah ada, tidak ada yang diubah (password tidak ditimpa).
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $phone = trim((string) config('warung.admin.phone'));
        $password = (string) config('warung.admin.password');
        $name = trim((string) config('warung.admin.name')) ?: 'Admin Warung Kangkin';
        $email = trim((string) config('warung.admin.email')) ?: null;

        if (! preg_match('/^08\d{8,12}$/', $phone)) {
            throw new \RuntimeException('ADMIN_PHONE belum diisi atau formatnya salah (contoh: 081234567890).');
        }

        if (strlen($password) < 12 || in_array(strtolower($password), ['password', 'password123', 'admin123456'], true)) {
            throw new \RuntimeException('ADMIN_PASSWORD wajib diisi, minimal 12 karakter, dan bukan kata sandi umum.');
        }

        if (User::where('phone', $phone)->exists()) {
            $this->command?->warn("Akun dengan nomor {$phone} sudah ada; tidak diubah.");

            return;
        }

        User::create([
            'name' => $name,
            'phone' => $phone,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'admin',
        ]);

        $this->command?->info("Admin dibuat untuk nomor {$phone}. Hapus ADMIN_PASSWORD dari .env setelah ini.");
    }
}