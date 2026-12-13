<div class="min-h-dvh bg-base-100">
    <x-shop.appbar title="Daftar" :back="route('customer.login', $redirect ? ['redirect' => $redirect] : [])" class="!border-0" />

    <div class="mx-auto max-w-sm px-5 pb-10 pt-2">
        <h2 class="text-2xl font-extrabold leading-tight">Buat akun pembeli</h2>
        <p class="mt-1 text-sm text-base-content/60">Data checkout terisi otomatis di pesanan berikutnya.</p>

        <form wire:submit="register" class="mt-6 space-y-4" novalidate x-data="{ show: false }">
            <div>
                <label for="name" class="shop-label">Nama lengkap atau panggilan</label>
                <input id="name" type="text" autocomplete="name" wire:model="name" placeholder="Contoh: Ibu Siti" class="shop-input">
                @error('name') <p class="shop-error" data-error>{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="phone" class="shop-label">Nomor WhatsApp</label>
                <input id="phone" type="tel" inputmode="tel" autocomplete="tel" wire:model="phone" placeholder="081234567890" class="shop-input">
                <p class="mt-1.5 text-xs text-base-content/55">Pesanan lama dengan nomor ini otomatis tersambung.</p>
                @error('phone') <p class="shop-error" data-error>{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="email" class="shop-label">Email <span class="font-normal text-base-content/50">(opsional)</span></label>
                <input id="email" type="email" autocomplete="email" wire:model="email" class="shop-input">
                @error('email') <p class="shop-error" data-error>{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password" class="shop-label">Password</label>
                <input id="password" type="password" :type="show ? 'text' : 'password'" autocomplete="new-password" wire:model="password" placeholder="Minimal 6 karakter" class="shop-input">
                @error('password') <p class="shop-error" data-error>{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password_confirmation" class="shop-label">Ulangi password</label>
                <input id="password_confirmation" type="password" :type="show ? 'text' : 'password'" autocomplete="new-password" wire:model="password_confirmation" class="shop-input">
            </div>

            <label class="flex cursor-pointer items-center gap-2.5 text-[13px]">
                <input type="checkbox" x-model="show" class="checkbox checkbox-primary checkbox-sm">
                Tampilkan password
            </label>

            <button type="submit" wire:loading.attr="disabled" class="shop-btn shop-btn-primary w-full">
                <span wire:loading wire:target="register" class="loading loading-spinner loading-xs"></span>
                Daftar
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-base-content/65">
            Sudah punya akun?
            <a href="{{ route('customer.login', $redirect ? ['redirect' => $redirect] : []) }}" wire:navigate class="font-bold text-primary">Masuk</a>
        </p>
    </div>
</div>