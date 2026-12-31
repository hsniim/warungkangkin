@props(['name', 'filled' => false])
<svg {{ $attributes->merge(['class' => 'size-5 shrink-0']) }} viewBox="0 0 24 24" fill="{{ $filled ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('home')
            <path d="M3.5 10.6 12 3.8l8.5 6.8V19a1.5 1.5 0 0 1-1.5 1.5h-4.2v-5.2H9.2v5.2H5A1.5 1.5 0 0 1 3.5 19z"/>
            @break
        @case('grid')
            <rect x="4" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="4" y="13.5" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.5"/>
            @break
        @case('cart')
            <path d="M3 4h2.2l2.3 11h10.6l2.1-8H6.2"/><circle cx="9.2" cy="19.3" r="1.4"/><circle cx="16.8" cy="19.3" r="1.4"/>
            @break
        @case('receipt')
            <path d="M6 3.5h12v17l-2.4-1.6-1.8 1.6-1.8-1.6-1.8 1.6-1.8-1.6L6 20.5z"/><path d="M9 8.5h6M9 12.5h6" stroke="{{ $filled ? '#fff' : 'currentColor' }}"/>
            @break
        @case('user')
            <circle cx="12" cy="8" r="4"/><path d="M4.5 20c.8-3.800 3.8-5.5 7.5-5.5s6.7 1.7 7.5 5.5z"/>
            @break
        @case('search')
            <circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/>
            @break
        @case('back')
            <path d="M19 12H5m6-6-6 6 6 6"/>
            @break
        @case('chevron')
            <path d="m9 5 7 7-7 7"/>
            @break
        @case('grip')
            <circle cx="9" cy="6" r="1.2" fill="currentColor"/><circle cx="15" cy="6" r="1.2" fill="currentColor"/><circle cx="9" cy="12" r="1.2" fill="currentColor"/><circle cx="15" cy="12" r="1.2" fill="currentColor"/><circle cx="9" cy="18" r="1.2" fill="currentColor"/><circle cx="15" cy="18" r="1.2" fill="currentColor"/>
            @break
        @case('x')
            <path d="M6 6l12 12M18 6 6 18"/>
            @break
        @case('plus')
            <path d="M12 5v14M5 12h14"/>
            @break
        @case('minus')
            <path d="M5 12h14"/>
            @break
        @case('trash')
            <path d="M4.5 7h15M9.5 7V4.5h5V7m-8 0 1 13h9l1-13M10 11v5m4-5v5"/>
            @break
        @case('check')
            <path d="m5 12.5 4.5 4.5L19 7.5"/>
            @break
        @case('star')
            <path d="m12 3.5 2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9l-5.2 2.7 1-5.8-4.3-4.1 5.9-.9z"/>
            @break
        @case('store')
            <path d="M4 9.5 5.3 4h13.4L20 9.500a2.7 2.7 0 0 1-5.3 0 2.7 2.7 0 0 1-5.4 0 2.7 2.7 0 0 1-5.3 0zM5.5 12.500V20h13v-7.500M10 20v-4.500h4V20"/>
            @break
        @case('pin')
            <path d="M12 21s-7-6-7-11.500a7 7 0 0 1 14 0C19 15 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>
            @break
        @case('clock')
            <circle cx="12" cy="12" r="8.500"/><path d="M12 7.500V12l3 2"/>
            @break
        @case('copy')
            <rect x="8.500" y="8.500" width="11" height="11" rx="2.500"/><path d="M15.500 5.500a2 2 0 0 0-2-1H6.500a2 2 0 0 0-2 2v7a2 2 0 0 0 1 2"/>
            @break
        @case('cash')
            <rect x="3" y="6" width="18" height="12" rx="2.500"/><circle cx="12" cy="12" r="2.800"/>
            @break
        @case('qr')
            <path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h2.500v2.500M20 14v.1M14 20h.1M17.500 20H20v-3"/>
            @break
        @case('bank')
            <path d="M4 9.500 12 4l8 5.500zM6 12v5m4-5v5m4-5v5m4-5v5M4 20h16"/>
            @break
        @case('camera')
            <path d="M4 8.500A1.500 1.500 0 0 1 5.500 7H8l1.500-2.500h5L16 7h2.500A1.500 1.500 0 0 1 20 8.500v9a1.500 1.500 0 0 1-1.500 1.500h-13A1.500 1.500 0 0 1 4 17.500z"/><circle cx="12" cy="13" r="3.500"/>
            @break
        @case('chat')
            <path d="M20 11.500a7.500 7.500 0 0 1-11 6.600L4 19.500l1.400-4.700A7.500 7.500 0 1 1 20 11.500z"/>
            @break
        @case('alert')
            <path d="M12 4 21 19.500H3zM12 10v4.500m0 2.700v.1"/>
            @break
        @case('eye')
            <path d="M2.500 12S6 5.500 12 5.500 21.500 12 21.500 12 18 18.500 12 18.500 2.500 12 2.500 12z"/><circle cx="12" cy="12" r="3"/>
            @break
        @case('megaphone')
            <path d="m3 11 18-6v14L3 13v-2z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>
            @break
        @case('sort')
            <path d="M7 4v16m0 0-3-3m3 3 3-3M17 20V4m0 0-3 3m3-3 3 3"/>
            @break
        @case('bell')
            <path d="M6 9a6 6 0 0 1 12 0c0 6 2.500 7.500 2.500 7.500h-17S6 15 6 9zM10 20a2 2 0 0 0 4 0"/>
            @break
        @case('sliders')
            <path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>
            @break
        @case('headset')
            <path d="M4 14v-2a8 8 0 0 1 16 0v2M4 14.5A1.5 1.5 0 0 1 5.500 13H7a1 1 0 0 1 1 1v3.500a1 1 0 0 1-1 1H5.500A1.500 1.500 0 0 1 4 17zm16 0a1.500 1.500 0 0 0-1.500-1.500H17a1 1 0 0 0-1 1v3.500a1 1 0 0 0 1 1h1.500A1.500 1.500 0 0 0 20 17zm-1 4c0 1.500-1.800 2.500-5 2.500"/>
            @break
        @case('box')
            <path d="m12 3 8 4.2v9.600L12 21l-8-4.200V7.200zM4 7.200l8 4.300 8-4.300M12 11.500V21"/>
            @break
        @case('chart')
            <path d="M4 20h16M7 20v-7m5 7V5m5 15v-10"/>
            @break
        @case('grid')
            <path d="M4 4h6.500v6.500H4zM13.500 4H20v6.500h-6.500zM4 13.500h6.500V20H4zM13.500 13.500H20V20h-6.500z"/>
            @break
        @case('users')
            <circle cx="9" cy="8.500" r="3.500"/><path d="M2.500 19.500c.6-3.400 3.200-5 6.500-5s5.900 1.6 6.500 5M15.500 5.200a3.500 3.500 0 0 1 0 6.600M17.500 14.800c2.3.6 3.700 2.200 4 4.700"/>
            @break
        @case('card')
            <rect x="3" y="5.500" width="18" height="13" rx="2.500"/><path d="M3 10h18M7 15h4"/>
            @break
        @case('logout')
            <path d="M14 4.500H6.500a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2H14M10 12h10m-3.500-3.500L20 12l-3.500 3.500"/>
            @break
        @case('edit')
            <path d="M4.500 19.500 5.500 15 16 4.500l3.500 3.500L9 18.500zM14 6.500 17.500 10"/>
            @break
        @case('history')
            <path d="M4.500 12a7.500 7.500 0 1 0 2.2-5.300L4.500 9m0-4.500V9H9M12 8v4.500l3 1.800"/>
            @break
        @case('download')
            <path d="M12 4v11m-4.500-4.500L12 15l4.500-4.500M5 19.500h14"/>
            @break
        @case('image')
            <rect x="3.500" y="4.500" width="17" height="15" rx="2.500"/><circle cx="9" cy="10" r="1.500"/><path d="m5 18 5-5 3 3 3-3 4 4"/>
            @break
        @case('repeat')
            <path d="M4 11a7 7 0 0 1 12.500-3.500L19 10m0-5v5h-5M20 13a7 7 0 0 1-12.500 3.500L5 14m0 5v-5h5"/>
            @break
    @endswitch
</svg>