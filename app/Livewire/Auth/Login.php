<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Component;

class Login extends Component
{
    public string $login_id = '';
    public string $password = '';
    public bool $remember = true;

    public function mount(): void
    {
        if (Auth::check() && Auth::user()->isAdmin()) {
            $this->redirectRoute('admin.orders', navigate: true);
        }
    }

    public function authenticate(): void
    {
        $this->validate([
            'login_id' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'login_id.required' => 'Masukkan nomor WhatsApp atau email admin.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $throttleKey = Str::lower(trim($this->login_id)) . '|' . request()->ip();
        $ipKey = 'login-ip:' . request()->ip();

        if (RateLimiter::tooManyAttempts($ipKey, (int) config('warung.login_max_failures_per_ip', 20))) {
            $this->addError('login_id', 'Terlalu banyak percobaan login dari alamat ini. Coba lagi beberapa saat lagi.');
            return;
        }

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->addError('login_id', "Terlalu banyak percobaan login gagal. Coba lagi dalam {$seconds} detik.");
            return;
        }

        $field = filter_var($this->login_id, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        if (! Auth::attempt([$field => trim($this->login_id), 'password' => $this->password], $this->remember)) {
            RateLimiter::hit($throttleKey, 60);
            RateLimiter::hit($ipKey, 60);
            $this->addError('login_id', 'Nomor WhatsApp/Email atau password salah.');
            return;
        }

        if (! Auth::user()->isAdmin()) {
            Auth::logout();
            $this->addError('login_id', 'Akun ini tidak memiliki akses ke panel pemilik warung.');
            return;
        }

        RateLimiter::clear($throttleKey);
        session()->regenerate();
        $this->redirectRoute('admin.orders', navigate: true);
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}