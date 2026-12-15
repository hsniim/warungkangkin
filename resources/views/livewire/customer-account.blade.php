<div x-data="{ show: false }">
    <x-shop.appbar title="Akun saya" :back="route('home')">
        <x-shop.contact-button />
    </x-shop.appbar>

    <div class="mx-auto max-w-xl space-y-2 sm:space-y-3 sm:pt-3">
        <section class="shop-block">
            <div class="flex items-center gap-3">
                <span class="grid size-14 shrink-0 place-items-center rounded-full bg-accent text-xl font-extrabold text-white">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                <div class="min-w-0">
                    <p class="truncate text-base font-extrabold">{{ $user->name }}</p>
                    <p class="text-[13px] text-base-content/60">{{ $user->phone }}</p>
                </div>
            </div>

            <a href="{{ route('orders.index') }}" wire:navigate class="mt-4 flex items-center gap-3 border-t border-base-300 pt-4">
                <x-shop.icon name="receipt" class="size-6 text-primary" />
                <span class="flex-1">
                    <span class="block text-sm font-bold">Riwayat pesanan</span>
                    <span class="block text-xs text-base-content/55">{{ $completedOrdersCount }} pesanan selesai</span>
                </span>
                <x-shop.icon name="chevron" class="size-4 text-base-content/40" />
            </a>
        </section>

        <form wire:submit="updateProfile" class="shop-block space-y-4" novalidate>
            <h2 class="shop-title">Data diri</h2>

            <div>
                <label for="name" class="shop-label">Nama lengkap</label>
                <input id="name" type="text" autocomplete="name" wire:model="name" class="shop-input">
                @error('name') <p class="shop-error" data-error>{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="phone" class="shop-label">Nomor WhatsApp</label>
                <input id="phone" type="tel" inputmode="tel" autocomplete="tel" wire:model="phone" class="shop-input">
                @error('phone') <p class="shop-error" data-error>{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="email" class="shop-label">Email <span class="font-normal text-base-content/50">(opsional)</span></label>
                <input id="email" type="email" autocomplete="email" wire:model="email" class="shop-input">
                @error('email') <p class="shop-error" data-error>{{ $message }}</p> @enderror
            </div>

            <button type="submit" wire:loading.attr="disabled" class="shop-btn shop-btn-primary w-full">Simpan profil</button>
        </form>

        <form wire:submit="updatePassword" class="shop-block space-y-4" novalidate>
            <div class="flex items-center justify-between gap-3">
                <h2 class="shop-title">Ubah password</h2>
                <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold">
                    <input type="checkbox" x-model="show" class="checkbox checkbox-primary checkbox-xs"> Tampilkan
                </label>
            </div>

            <div>
                <label for="current_password" class="shop-label">Password lama</label>
                <input id="current_password" :type="show ? 'text' : 'password'" type="password" autocomplete="current-password" wire:model="current_password" class="shop-input">
                @error('current_password') <p class="shop-error" data-error>{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="new_password" class="shop-label">Password baru</label>
                <input id="new_password" :type="show ? 'text' : 'password'" type="password" autocomplete="new-password" wire:model="new_password" placeholder="Minimal 6 karakter" class="shop-input">
                @error('new_password') <p class="shop-error" data-error>{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="new_password_confirmation" class="shop-label">Ulangi password baru</label>
                <input id="new_password_confirmation" :type="show ? 'text' : 'password'" type="password" autocomplete="new-password" wire:model="new_password_confirmation" class="shop-input">
            </div>

            <button type="submit" wire:loading.attr="disabled" class="shop-btn shop-btn-outline w-full">Perbarui password</button>
        </form>

        <x-shop.install-app class="px-4 pt-3" />

        <form method="POST" action="{{ route('logout') }}" class="px-4 py-4">
            @csrf
            <button type="submit" class="shop-btn w-full border border-base-300 bg-base-100 text-error">Keluar dari akun</button>
        </form>
    </div>
</div>