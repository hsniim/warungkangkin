{{-- Toast Notifikasi (tetap tampil saat pindah halaman) --}}
<div
    x-data="{
        show: false,
        message: '',
        type: 'success',
        timer: null,
        notify(detail) {
            this.message = detail.message || '';
            this.type = detail.type || 'success';
            this.show = true;
            clearTimeout(this.timer);
            this.timer = setTimeout(() => { this.show = false }, this.type === 'error' ? 4500 : 2600);
        }
    }"
    x-on:toast.window="notify($event.detail)"
    x-cloak
    x-show="show"
    x-transition.opacity.duration.200ms
    class="pointer-events-none fixed inset-x-0 top-16 z-[60] flex justify-center px-4"
    role="status"
    aria-live="polite"
>
    <div
        x-on:click="show = false"
        class="pointer-events-auto flex max-w-md items-center gap-2.5 rounded-2xl bg-[#1c1c1c] px-4 py-3 text-[13px] font-semibold text-white shadow-lg"
    >
        <span class="size-2 shrink-0 rounded-full" :class="type === 'error' ? 'bg-[#ff5a66]' : 'bg-[#3ddc52]'"></span>
        <span x-text="message"></span>
    </div>
</div>