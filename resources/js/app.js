// 1. Kompresi gambar otomatis di browser sebelum diunggah ke server
window.warungCompressImage = function (file, maxDimension = 1280, quality = 0.78) {
    return new Promise((resolve) => {
        if (!file || !file.type.startsWith('image/')) {
            resolve(file);
            return;
        }

        const objectUrl = URL.createObjectURL(file);
        const img = new Image();

        img.onload = () => {
            URL.revokeObjectURL(objectUrl);

            let width = img.width;
            let height = img.height;

            if (width > maxDimension || height > maxDimension) {
                if (width > height) {
                    height = Math.round((height * maxDimension) / width);
                    width = maxDimension;
                } else {
                    width = Math.round((width * maxDimension) / height);
                    height = maxDimension;
                }
            }

            const canvas = document.createElement('canvas');
            canvas.width = width;
            canvas.height = height;

            const ctx = canvas.getContext('2d');
            ctx.drawImage(img, 0, 0, width, height);

            canvas.toBlob(
                (blob) => {
                    if (!blob) {
                        resolve(file);
                        return;
                    }
                    const cleanName = file.name.replace(/\.[^/.]+$/, '') + '.jpg';
                    resolve(new File([blob], cleanName, { type: 'image/jpeg', lastModified: Date.now() }));
                },
                'image/jpeg',
                quality
            );
        };

        img.onerror = () => {
            URL.revokeObjectURL(objectUrl);
            resolve(file);
        };

        img.src = objectUrl;
    });
};

// 2. Penanganan halus jika sesi kadaluarsa (419 Page Expired)
document.addEventListener('livewire:init', () => {
    Livewire.hook('request', ({ fail }) => {
        fail(({ status, preventDefault }) => {
            if (status === 419) {
                preventDefault();
                window.location.reload();
            }
        });
    });
});

// 3. Salin teks. Cadangan execCommand dipakai karena navigator.clipboard
//    tidak tersedia bila warung diakses lewat HTTP biasa (misal IP home server).
window.warungCopy = async function (text, label = 'Teks') {
    let ok = false;

    try {
        await navigator.clipboard.writeText(text);
        ok = true;
    } catch (e) {
        const area = document.createElement('textarea');
        area.value = text;
        area.style.position = 'fixed';
        area.style.opacity = '0';
        document.body.appendChild(area);
        area.select();
        ok = document.execCommand('copy');
        area.remove();
    }

    window.dispatchEvent(
        new CustomEvent('toast', {
            detail: ok
                ? { message: `${label} disalin.`, type: 'success' }
                : { message: `Gagal menyalin. Tekan lama teksnya untuk menyalin manual.`, type: 'error' },
        })
    );
};

// 3b. Simpan gambar (mis. QRIS toko) ke HP: Web Share di ponsel agar bisa langsung ke galeri
//     (iOS tidak mendukung unduhan langsung), unduhan biasa di peramban lain.
window.warungSaveImage = async function (url, filename = 'qris.png') {
    const toast = (message, type = 'success') =>
        window.dispatchEvent(new CustomEvent('toast', { detail: { message, type } }));

    try {
        const response = await fetch(url, { credentials: 'same-origin' });
        if (!response.ok) throw new Error('fetch');
        const blob = await response.blob();
        const file = new File([blob], filename, { type: blob.type || 'image/png' });
        const mobile = /android|iphone|ipad|ipod/i.test(navigator.userAgent);

        if (mobile && navigator.canShare && navigator.canShare({ files: [file] })) {
            try {
                await navigator.share({ files: [file], title: filename });
                return;
            } catch (e) {
                if (e && e.name === 'AbortError') return; // ditutup pengguna
            }
        }

        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        link.remove();
        setTimeout(() => URL.revokeObjectURL(link.href), 4000);
        toast('Gambar QRIS disimpan.');
    } catch (e) {
        toast('Gagal menyimpan. Tekan lama gambar QRIS lalu pilih Simpan.', 'error');
    }
};

// 4. Setelah form dikirim, gulir ke pesan kesalahan pertama agar tidak terlewat
let formSubmitted = false;
document.addEventListener('submit', () => (formSubmitted = true), true);

document.addEventListener('livewire:init', () => {
    Livewire.hook('commit', ({ succeed }) => {
        succeed(() => {
            if (!formSubmitted) return;
            formSubmitted = false;

            setTimeout(() => {
                document.querySelector('[data-error]')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }, 50);
        });
    });
});

// 5. Status buka/tutup keranjang disimpan global agar tetap terdefinisi saat halaman berganti
document.addEventListener('alpine:init', () => Alpine.store('cart', { open: false }));
document.addEventListener('livewire:navigating', () => (Alpine.store('cart').open = false));

// 5b. Tombol kembali pintar (a[data-smart-back]): bila pembeli sudah berpindah halaman di dalam warung,
//     kembali ke halaman sebelumnya (filter dan posisi gulir terjaga). Bila tidak, tautan biasa ke
//     tujuan cadangan tetap berjalan, jadi tombol selalu berfungsi.
window.wkNavCount = 0;
document.addEventListener('livewire:navigated', () => window.wkNavCount++);
// Livewire memulai navigasi tautan wire:navigate saat tombol ditekan (mousedown/Enter), bukan saat klik
// selesai. Karena itu untuk tautan kembali, kedua event itu dihentikan lebih dulu; kalau tidak, halaman
// dimuat dua kali (sekali sebagai halaman baru, sekali lewat history.back) dan terlihat berkedip.
const smartBackLink = (e) => {
    const link = e.target.closest ? e.target.closest('a[data-smart-back]') : null;
    return link && window.wkNavCount > 1 ? link : null;
};
document.addEventListener('mousedown', (e) => {
    if (e.button === 0 && !e.metaKey && !e.ctrlKey && !e.shiftKey && smartBackLink(e)) e.stopPropagation();
}, true);
document.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && smartBackLink(e)) e.stopPropagation();
}, true);
document.addEventListener('click', (e) => {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey) return;
    if (smartBackLink(e)) {
        e.preventDefault();
        e.stopPropagation();
        history.back();
    }
}, true);

// 5c. Posisi gulir: Livewire hanya menyimpan gulir elemen body, bukan gulir jendela, sehingga tombol
//     kembali selalu mendarat di paling atas. Di sini posisi gulir tiap halaman dicatat (di memori,
//     murah) dan dipulihkan hanya saat pembeli kembali/maju lewat riwayat peramban.
(() => {
    const positions = new Map();
    let key = location.href;
    let popped = false;
    let leaving = false;
    let ticking = false;

    window.addEventListener('scroll', () => {
        if (ticking) return;
        ticking = true;
        requestAnimationFrame(() => {
            // Saat berpindah halaman, gulir ke atas milik halaman baru tidak boleh menimpa catatan halaman lama
            if (!leaving) positions.set(key, window.scrollY);
            ticking = false;
        });
    }, { passive: true });

    document.addEventListener('livewire:navigate', () => {
        // Pada kembali/maju lewat riwayat, peramban sudah menggulir ke atas sebelum event ini; jangan dicatat
        if (!popped) positions.set(key, window.scrollY);
        leaving = true;
    });
    window.addEventListener('popstate', () => { popped = true; leaving = true; });

    document.addEventListener('livewire:navigated', () => {
        key = location.href;
        leaving = false;
        if (!popped) return;
        popped = false;
        const y = positions.get(key);
        if (!y) return;
        // Livewire menggulir ke atas sesudah event ini. Jika dibiarkan, halaman sempat tergambar di atas lalu
        // melompat (berkedip). Jadi gulir dipulihkan sekarang (sebelum frame pertama) dan perintah gulir ke
        // atas dari Livewire diabaikan sebentar.
        // Fungsi asli disimpan lalu dipasang kembali (bukan di-delete: pada window itu menghapusnya permanen)
        const nativeScrollTo = window.scrollTo;
        const nativeScroll = window.scroll;
        const real = (opts) => nativeScrollTo.call(window, opts);
        window.scrollTo = window.scroll = () => {};
        real({ top: y, left: 0, behavior: 'instant' });
        setTimeout(() => {
            window.scrollTo = nativeScrollTo;
            window.scroll = nativeScroll;
            if (Math.abs(window.scrollY - y) > 2) real({ top: y, left: 0, behavior: 'instant' });
        }, 350);
    });
})();

// 6. Admin: beri tahu bila jumlah pesanan aktif bertambah saat halaman antrean terbuka
let lastActiveOrders = null;
window.warungWatchOrders = function (count) {
    if (lastActiveOrders !== null && count > lastActiveOrders) {
        window.dispatchEvent(new CustomEvent('toast', { detail: { message: 'Ada pesanan baru masuk.', type: 'success' } }));
        warungBeep();
    }
    lastActiveOrders = count;
};

// Bunyi pendek tanpa berkas audio. Peramban hanya mengizinkannya setelah halaman pernah disentuh.
function warungBeep() {
    try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        [0, 0.18].forEach((delay) => {
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.frequency.value = 880;
            gain.gain.value = 0.08;
            osc.connect(gain).connect(ctx.destination);
            osc.start(ctx.currentTime + delay);
            osc.stop(ctx.currentTime + delay + 0.12);
        });
        setTimeout(() => ctx.close(), 600);
    } catch (e) {
        // Audio tidak tersedia: notifikasi teks tetap tampil
    }
}

// 7. Dialog konfirmasi bergaya warung (pengganti confirm() bawaan peramban)
document.addEventListener('alpine:init', () => {
    Alpine.store('dialog', {
        open: false,
        title: '',
        text: '',
        ok: 'Ya',
        cancel: 'Batal',
        danger: false,
        action: null,

        ask({ title, text = '', ok = 'Ya', cancel = 'Batal', danger = false, action }) {
            Object.assign(this, { title, text, ok, cancel, danger, action, open: true });
        },
        yes() {
            const action = this.action;
            this.close();
            action?.();
        },
        close() {
            this.open = false;
            this.action = null;
        },
    });
});
document.addEventListener('livewire:navigating', () => window.Alpine?.store('dialog')?.close());

// 8. Galat server tampil sebagai dialog warung, bukan jendela galat mentah
document.addEventListener('livewire:init', () => {
    Livewire.hook('request', ({ fail }) => {
        fail(({ status, preventDefault }) => {
            if (status < 500) return;
            preventDefault();
            Alpine.store('dialog').ask({
                title: 'Terjadi kendala',
                text: 'Permintaan belum berhasil diproses. Muat ulang halaman lalu coba lagi.',
                ok: 'Muat ulang',
                cancel: 'Tutup',
                danger: true,
                action: () => window.location.reload(),
            });
        });
    });
});

// 9. Mode pasang di HP: daftarkan service worker dan simpan tawaran pemasangan dari peramban
if ('serviceWorker' in navigator && window.isSecureContext) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
}

let installPrompt = null;
const isStandalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
const isIos = /iphone|ipad|ipod/i.test(navigator.userAgent);
const syncInstall = () => {
    const store = window.Alpine?.store('install');
    if (store) store.ready = !isStandalone && (installPrompt !== null || isIos);
};

window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    installPrompt = event;
    syncInstall();
});
window.addEventListener('appinstalled', () => {
    installPrompt = null;
    syncInstall();
});

document.addEventListener('alpine:init', () => {
    Alpine.store('install', {
        ready: !isStandalone && (installPrompt !== null || isIos),
        async run() {
            if (!installPrompt) {
                Alpine.store('dialog').ask({
                    title: 'Pasang di iPhone',
                    text: 'Buka menu Bagikan di Safari, lalu pilih "Tambah ke Layar Utama".',
                    ok: 'Mengerti',
                    cancel: 'Tutup',
                });
                return;
            }
            installPrompt.prompt();
            await installPrompt.userChoice;
            installPrompt = null;
            syncInstall();
        },
    });
});

// 10. Pesanan siap diambil: dialog, bunyi, getar, dan notifikasi sistem bila sudah diizinkan
window.warungOrderReady = function (code) {
    const key = 'wk-ready-' + code;
    try {
        if (localStorage.getItem(key)) return;
        localStorage.setItem(key, '1');
    } catch (e) {
        // Penyimpanan diblokir: pemberitahuan tetap ditampilkan
    }

    const title = 'Pesanan siap diambil';
    const text = `Tunjukkan kode ${code} di warung.`;

    setTimeout(() => Alpine.store('dialog').ask({ title, text, ok: 'Oke', cancel: 'Tutup', action: () => window.scrollTo({ top: 0, behavior: 'smooth' }) }), 50);
    warungBeep();
    navigator.vibrate?.([200, 100, 200]);

    if (document.hidden && 'Notification' in window && Notification.permission === 'granted') {
        navigator.serviceWorker?.ready.then((reg) =>
            reg.showNotification(title, { body: text, icon: '/icon-192.png', tag: key, data: { url: location.href } }),
        );
    }
};

// 11. Pembesar foto: semua elemen ber-atribut data-zoom membukanya.
// Bila elemen membawa data-zoom-gallery (daftar URL JSON) dan data-zoom-index, pembesar bisa berpindah antarfoto.
document.addEventListener('alpine:init', () => {
    Alpine.store('photo', {
        src: null,
        title: 'Foto',
        list: [],
        index: 0,
        open(src, title, list = [], index = 0) {
            this.title = title || 'Foto';
            this.list = Array.isArray(list) && list.length > 1 ? list : [];
            this.index = this.list.length ? Math.min(Math.max(index, 0), this.list.length - 1) : 0;
            this.src = this.list.length ? this.list[this.index] : src;
        },
        step(direction) {
            if (this.list.length < 2) return;
            this.index = (this.index + direction + this.list.length) % this.list.length;
            this.src = this.list[this.index];
        },
        close() {
            this.src = null;
            this.list = [];
        },
    });
});
document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-zoom]');
    if (!trigger) return;
    event.preventDefault();
    const src = trigger.dataset.zoom || trigger.querySelector('img')?.src;
    let list = [];
    try {
        list = trigger.dataset.zoomGallery ? JSON.parse(trigger.dataset.zoomGallery) : [];
    } catch {
        list = [];
    }
    if (src || list.length) Alpine.store('photo').open(src, trigger.dataset.zoomTitle, list, Number(trigger.dataset.zoomIndex) || 0);
});
document.addEventListener('livewire:navigating', () => window.Alpine?.store('photo')?.close());