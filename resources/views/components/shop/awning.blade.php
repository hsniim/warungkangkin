{{-- Kanopi warung: penanda khas untuk dialog & notifikasi. tone="danger" untuk tindakan berisiko --}}
@props(['tone' => 'brand'])

<div {{ $attributes->class(['awning', 'awning-danger' => $tone === 'danger']) }} aria-hidden="true">
    @for ($i = 0; $i < 12; $i++)<i></i>@endfor
</div>