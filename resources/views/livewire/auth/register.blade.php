<div class="min-h-dvh bg-base-100 md:bg-base-200 md:pb-16">
    <x-shop.appbar title="Daftar" :back="route('customer.login', $redirect ? ['redirect' => $redirect] : [])" class="!border-0 md:hidden" />

    <div class="mx-auto max-w-sm px-5 pb-10 pt-2 md:mt-12 md:max-w-md md:rounded-3xl md:border md:border-base-300 md:bg-base-100 md:px-10 md:py-10">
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

                @if ($waGatewayAvailable)
                    @if ($phoneVerified)
                        <p class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-accent/12 px-3 py-1 text-xs font-bold text-primary">
                            <x-shop.icon name="check" class="size-3.5" /> Nomor Terverifikasi
                        </p>
                    @else
                        <button type="button" wire:click="startPhoneVerification" wire:loading.attr="disabled" wire:target="startPhoneVerification" class="shop-btn shop-btn-outline mt-2 w-full">
                            <span wire:loading wire:target="startPhoneVerification" class="loading loading-spinner loading-xs"></span>
                            <x-shop.icon name="chat" class="size-5" />
                            Verifikasi lewat WhatsApp
                        </button>
                        <p class="mt-1.5 text-xs leading-relaxed text-base-content/55">Wajib agar akun aman: cukup satu ketukan, tanpa kode yang harus diingat.</p>
                    @endif
                @endif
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

    @if ($showVerificationModal)
        <x-shop.phone-verify-sheet :code="$verificationCode" :url="$verificationWaUrl" />
    @endif
</div>