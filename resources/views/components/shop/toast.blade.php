{{-- Notifikasi: tanda centang, teks, dan garis sisa waktu (tetap tampil saat pindah halaman) --}}
<div
    x-data="{
        show: false,
        message: '',
        type: 'success',
        seq: 0,
        duration: 2600,
        timer: null,
        notify(detail) {
            this.message = detail.message || '';
            this.type = detail.type || 'success';
            this.duration = this.type === 'error' ? 4500 : 2600;
            this.seq++;
            this.show = true;
            clearTimeout(this.timer);
            this.timer = setTimeout(() => { this.show = false }, this.duration);
        }
    }"
    x-on:toast.window="notify($event.detail)"
    x-cloak
    x-show="show"
    x-transition:enter="transition duration-300 ease-out"
    x-transition:enter-start="-translate-y-3 opacity-0"
    x-transition:leave="transition duration-200 ease-in"
    x-transition:leave-end="-translate-y-3 opacity-0"
    class="toast-wrap"
    role="status"
    aria-live="polite"
>
    <div class="toast-card" :class="type === 'error' && 'toast-card-error'">
        <span class="toast-icon" aria-hidden="true">
            <x-shop.icon name="check" class="size-5 [stroke-width:3]" x-show="type !== 'error'" />
            <x-shop.icon name="x" class="size-5 [stroke-width:3]" x-show="type === 'error'" />
        </span>

        <div class="min-w-0 flex-1">
            <p class="text-[11px] font-extrabold leading-tight" :class="type === 'error' ? 'text-error' : 'text-primary'" x-text="type === 'error' ? 'Belum berhasil' : 'Beres'"></p>
            <p class="text-[13px] font-semibold leading-snug [overflow-wrap:anywhere]" x-text="message"></p>
        </div>

        <button type="button" x-on:click="show = false" class="grid size-9 shrink-0 cursor-pointer place-items-center rounded-full text-base-content/40 active:bg-base-200" aria-label="Tutup notifikasi">
            <x-shop.icon name="x" class="size-4" />
        </button>

        {{-- Sisa waktu tampil --}}
        <template x-for="n in [seq]" :key="n">
            <span class="toast-timer" :style="`animation-duration:${duration}ms`"></span>
        </template>
    </div>
</div>