<div class="space-y-3">
    <div class="flex flex-col gap-2 sm:flex-row">
        <label class="flex h-12 shrink-0 items-center sm:flex-1 gap-2.5 rounded-full border border-base-300 bg-base-100 px-4 focus-within:border-accent">
            <span class="sr-only">Cari pelanggan</span>
            <x-shop.icon name="search" class="text-base-content/50" />
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Nama, nomor WA, atau email" class="min-w-0 flex-1 bg-transparent text-base outline-none">
        </label>
        <button type="button" wire:click="openCreateModal" class="shop-btn shop-btn-primary">
            <x-shop.icon name="plus" /> Tambah pelanggan
        </button>
    </div>

    <div class="grid items-start gap-3 xl:grid-cols-2">
        @forelse ($customers as $cust)
            @php
                $displayEmail = str_ends_with((string) $cust->email, '@warungkangkin.local') ? null : $cust->email;
                $waNum = preg_replace('/^0/', '62', preg_replace('/\D+/', '', (string) $cust->phone));
            @endphp
            <article wire:key="cust-{{ $cust->id }}" class="shop-card">
                <div class="flex items-center gap-3">
                    <span class="grid size-12 shrink-0 place-items-center rounded-full bg-accent/12 text-lg font-extrabold text-primary">{{ mb_strtoupper(mb_substr($cust->name, 0, 1)) }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-bold">{{ $cust->name }}</p>
                        <p class="truncate text-xs text-base-content/60">{{ $cust->phone ?? 'Tanpa nomor WA' }}</p>
                        @if ($displayEmail)
                            <p class="truncate text-xs text-base-content/60">{{ $displayEmail }}</p>
                        @endif
                    </div>
                    @if ($cust->phone)
                        <a href="https://wa.me/{{ $waNum }}" target="_blank" rel="noopener" class="shop-iconbtn border border-base-300 text-primary" aria-label="Chat WhatsApp {{ $cust->name }}">
                            <x-shop.icon name="chat" />
                        </a>
                    @endif
                </div>

                <dl class="mt-3 grid grid-cols-2 gap-3 rounded-xl bg-base-200 px-3 py-2.5 text-[13px]">
                    <div>
                        <dt class="text-xs text-base-content/55">Belanja selesai</dt>
                        <dd class="font-extrabold">{{ $cust->completed_orders_count }} kali</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-base-content/55">Total belanja</dt>
                        <dd class="font-extrabold">Rp{{ number_format((float) ($cust->completed_total_spent ?? 0), 0, ',', '.') }}</dd>
                    </div>
                </dl>

                <div class="mt-3 flex gap-2">
                    <button type="button" wire:click="openEditModal({{ $cust->id }})" class="shop-btn shop-btn-quiet shop-btn-sm flex-1">
                        <x-shop.icon name="edit" class="size-4" /> Ubah / reset sandi
                    </button>
                    <button type="button" wire:click="confirmDeleteCustomer({{ $cust->id }})" class="shop-btn shop-btn-sm text-error">
                        <x-shop.icon name="trash" class="size-4" /> Hapus
                    </button>
                </div>
            </article>
        @empty
            <x-admin.empty icon="users" title="Belum ada pelanggan yang cocok" text="Akun yang didaftarkan pembeli akan muncul di sini." class="xl:col-span-2" />
        @endforelse
    </div>

    {{ $customers->links('components.admin.pagination') }}

    @if ($showFormModal)
        <x-admin.modal :title="$editingCustomerId ? 'Ubah akun pelanggan' : 'Pelanggan baru'" close="$set('showFormModal', false)" :backdrop="false">
            <form id="customer-form" wire:submit="saveCustomer" class="space-y-4" novalidate x-data="{ show: false }">
                <div>
                    <label for="c-name" class="shop-label">Nama lengkap</label>
                    <input id="c-name" type="text" wire:model="name" class="shop-input">
                    @error('name') <p class="shop-error" data-error>{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="c-phone" class="shop-label">Nomor WhatsApp</label>
                    <input id="c-phone" type="tel" inputmode="tel" wire:model="phone" placeholder="081234567890" class="shop-input">
                    @error('phone') <p class="shop-error" data-error>{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="c-email" class="shop-label">Email <span class="font-normal text-base-content/50">(opsional)</span></label>
                    <input id="c-email" type="email" wire:model="email" placeholder="nama@email.com" class="shop-input">
                    @error('email') <p class="shop-error" data-error>{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="c-pass" class="shop-label">{{ $editingCustomerId ? 'Password baru (kosongkan jika tetap)' : 'Password' }}</label>
                    <div class="relative">
                        <input id="c-pass" type="password" :type="show ? 'text' : 'password'" autocomplete="new-password" wire:model="password" placeholder="Minimal 6 karakter" class="shop-input pr-12">
                        <button type="button" x-on:click="show = ! show" class="shop-iconbtn absolute right-0.5 top-0.5" :class="show ? 'text-primary' : 'text-base-content/40'" aria-label="Tampilkan atau sembunyikan password">
                            <x-shop.icon name="eye" />
                        </button>
                    </div>
                    @error('password') <p class="shop-error" data-error>{{ $message }}</p> @enderror
                </div>
            </form>

            <x-slot:footer>
                <button type="button" wire:click="$set('showFormModal', false)" class="shop-btn shop-btn-quiet">Batal</button>
                <button type="submit" form="customer-form" wire:loading.attr="disabled" class="shop-btn shop-btn-primary flex-1">Simpan akun</button>
            </x-slot:footer>
        </x-admin.modal>
    @endif

    @if ($deletingCustomerId)
        <x-admin.modal title="Hapus akun pelanggan?" close="$set('deletingCustomerId', null)">
            <p class="text-[13px] leading-relaxed text-base-content/75">
                Akun <strong>{{ $deletingCustomerName }}</strong> akan dihapus. Riwayat transaksi dan laporan keuangan tetap tersimpan.
            </p>
            <x-slot:footer>
                <button type="button" wire:click="$set('deletingCustomerId', null)" class="shop-btn shop-btn-quiet flex-1">Batal</button>
                <button type="button" wire:click="deleteCustomer" wire:loading.attr="disabled" class="shop-btn flex-1 bg-error text-error-content">Ya, hapus</button>
            </x-slot:footer>
        </x-admin.modal>
    @endif
</div>