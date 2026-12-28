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

            // WebP lebih ringan; peramban yang belum bisa menyandikan WebP otomatis memakai JPEG.
            const finish = (blob, type) => {
                if (!blob) {
                    resolve(file);
                    return;
                }
                const ext = type === 'image/webp' ? '.webp' : '.jpg';
                const cleanName = file.name.replace(/\.[^/.]+$/, '') + ext;
                resolve(new File([blob], cleanName, { type, lastModified: Date.now() }));
            };

            canvas.toBlob(
                (blob) => {
                    if (blob && blob.type === 'image/webp') {
                        finish(blob, 'image/webp');
                        return;
                    }
                    canvas.toBlob((jpeg) => finish(jpeg, 'image/jpeg'), 'image/jpeg', quality);
                },
                'image/webp',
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
        let blob = await response.blob();

        // Gambar tersimpan sebagai WebP; diubah ke PNG agar semua galeri dan aplikasi pembayaran bisa membacanya.
        if (blob.type === 'image/webp') {
            try {
                const bitmap = await createImageBitmap(blob);
                const canvas = document.createElement('canvas');
                canvas.width = bitmap.width;
                canvas.height = bitmap.height;
                canvas.getContext('2d').drawImage(bitmap, 0, 0);
                bitmap.close?.();
                const png = await new Promise((done) => canvas.toBlob(done, 'image/png'));
                if (png) blob = png;
            } catch {
                filename = filename.replace(/\.png$/i, '.webp');
            }
        }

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
// Jumlah barang di keranjang disimpan satu kali di memori (n) supaya badge di mana pun selalu sama,
// termasuk saat kembali ke halaman lama yang diambil dari cache navigasi (yang menyimpan angka basi).
document.addEventListener('alpine:init', () => Alpine.store('cart', { open: false, n: Number(document.body?.dataset.cartCount || 0) }));
window.addEventListener('cart-updated', (event) => {
    const cart = window.Alpine?.store('cart');
    if (cart) cart.n = Number(event.detail?.totalItems ?? 0);
});
let cartNavBack = false;
window.addEventListener('popstate', () => (cartNavBack = true));
document.addEventListener('livewire:navigated', () => {
    const cart = window.Alpine?.store('cart');
    // Halaman yang baru diambil dari server membawa angka terbaru; halaman cache (tombol kembali) tidak.
    if (cart && !cartNavBack) cart.n = Number(document.body?.dataset.cartCount || 0);
    // Halaman cache (tombol kembali) membawa isi keranjang lama: segarkan lebih dulu, sebelum keranjang dibuka.
    if (cart && cartNavBack) {
        const drawer = document.querySelector('[data-cart-drawer]');
        if (drawer && Number(drawer.dataset.count) !== cart.n) setTimeout(() => window.Livewire?.dispatch('cart-updated', { totalItems: cart.n }), 0);
    }
    cartNavBack = false;
});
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

// 11. Pembesar foto layar penuh: semua elemen ber-atribut data-zoom membukanya.
// Bila elemen membawa data-zoom-gallery (daftar URL JSON) dan data-zoom-index, foto bisa digeser antarfoto.
document.addEventListener('alpine:init', () => {
    Alpine.store('photo', {
        title: 'Foto',
        list: [],
        index: 0,
        open(src, title, list = [], index = 0) {
            this.title = title || 'Foto';
            this.list = Array.isArray(list) && list.length ? list : src ? [src] : [];
            this.index = Math.min(Math.max(index, 0), Math.max(this.list.length - 1, 0));
        },
        close() {
            this.list = [];
        },
    });

    // Gestur: geser untuk pindah foto, cubit untuk zoom, ketuk 2x untuk zoom masuk/keluar, seret untuk menggeser saat zoom.
    // Semua perubahan tampilan langsung ke elemen (tanpa reaktivitas) agar tetap mulus di HP murah.
    Alpine.data('photoStage', () => {
        const MAX_SCALE = 4;
        const DOUBLE_TAP_SCALE = 2.5;
        const st = { i: 0, s: 1, x: 0, y: 0, drag: 0, axis: null, pointers: new Map(), pinch: null, down: null, lastTap: null };
        const clamp = (v, lo, hi) => Math.min(Math.max(v, lo), hi);

        return {
            onResize: null,

            init() {
                const photo = Alpine.store('photo');
                st.i = photo.index;
                st.s = 1; st.x = 0; st.y = 0; st.drag = 0; st.axis = null;
                st.pointers.clear(); st.pinch = null; st.down = null; st.lastTap = null;

                this.$refs.stage.addEventListener('wheel', (e) => {
                    e.preventDefault();
                    this.zoomAt(this.rel(e), st.s * (e.deltaY < 0 ? 1.18 : 1 / 1.18));
                    this.render(false);
                }, { passive: false });

                this.onResize = () => { this.clampPan(); this.render(false); };
                window.addEventListener('resize', this.onResize);
                this.$nextTick(() => this.render(false));
            },

            destroy() {
                window.removeEventListener('resize', this.onResize);
            },

            box() { return this.$refs.stage.getBoundingClientRect(); },
            img() { return this.$refs.track.querySelectorAll('img')[st.i]; },
            rel(point) { const b = this.box(); return { x: point.clientX - b.left - b.width / 2, y: point.clientY - b.top - b.height / 2 }; },

            // Seberapa jauh foto boleh digeser agar tepinya tidak lepas dari layar.
            limits(scale) {
                const b = this.box();
                const img = this.img();
                const nw = img?.naturalWidth || b.width;
                const nh = img?.naturalHeight || b.height;
                const fit = Math.min(b.width / nw, b.height / nh);
                return { x: Math.max(0, (nw * fit * scale - b.width) / 2), y: Math.max(0, (nh * fit * scale - b.height) / 2) };
            },
            clampPan() {
                const m = this.limits(st.s);
                st.x = clamp(st.x, -m.x, m.x);
                st.y = clamp(st.y, -m.y, m.y);
            },

            render(animate) {
                const b = this.box();
                const track = this.$refs.track;
                track.style.transition = animate ? 'transform .25s ease-out' : 'none';
                track.style.transform = `translate3d(${-st.i * b.width + st.drag}px,0,0)`;
                const img = this.img();
                if (img) {
                    img.style.transition = animate ? 'transform .22s ease-out' : 'none';
                    img.style.transform = `translate3d(${st.x}px,${st.y}px,0) scale(${st.s})`;
                }
            },

            // Zoom dengan titik (c) tetap berada di bawah jari/kursor.
            zoomAt(c, scale) {
                const next = clamp(scale, 1, MAX_SCALE);
                const k = next / st.s;
                st.x = c.x - (c.x - st.x) * k;
                st.y = c.y - (c.y - st.y) * k;
                st.s = next;
                if (next === 1) { st.x = 0; st.y = 0; }
                this.clampPan();
            },

            goTo(index) {
                const photo = Alpine.store('photo');
                const next = clamp(index, 0, photo.list.length - 1);
                if (next !== st.i) {
                    this.$refs.track.querySelectorAll('img').forEach((el) => { el.style.transform = ''; });
                    st.i = next; st.s = 1; st.x = 0; st.y = 0;
                    photo.index = next;
                }
                st.drag = 0;
                this.render(true);
            },
            step(direction) { this.goTo(st.i + direction); },

            down(e) {
                if (e.pointerType === 'mouse' && e.button !== 0) return;
                this.$refs.stage.setPointerCapture?.(e.pointerId);
                st.pointers.set(e.pointerId, { x: e.clientX, y: e.clientY });
                if (st.pointers.size === 2) {
                    const [a, b] = [...st.pointers.values()];
                    const c = this.rel({ clientX: (a.x + b.x) / 2, clientY: (a.y + b.y) / 2 });
                    st.pinch = { dist: Math.hypot(a.x - b.x, a.y - b.y) || 1, s: st.s, px: (c.x - st.x) / st.s, py: (c.y - st.y) / st.s };
                    st.down = null; st.axis = null; st.drag = 0;
                } else if (st.pointers.size === 1) {
                    st.down = { x: e.clientX, y: e.clientY, t: Date.now(), ox: st.x, oy: st.y, moved: false };
                    st.axis = null;
                }
            },

            move(e) {
                if (!st.pointers.has(e.pointerId)) return;
                st.pointers.set(e.pointerId, { x: e.clientX, y: e.clientY });

                if (st.pinch && st.pointers.size >= 2) {
                    const [a, b] = [...st.pointers.values()];
                    const dist = Math.hypot(a.x - b.x, a.y - b.y) || 1;
                    const c = this.rel({ clientX: (a.x + b.x) / 2, clientY: (a.y + b.y) / 2 });
                    st.s = clamp(st.pinch.s * (dist / st.pinch.dist), 1, MAX_SCALE);
                    st.x = c.x - st.pinch.px * st.s;
                    st.y = c.y - st.pinch.py * st.s;
                    this.clampPan();
                    this.render(false);
                    return;
                }

                const d = st.down;
                if (!d || st.pointers.size !== 1) return;
                const dx = e.clientX - d.x;
                const dy = e.clientY - d.y;
                if (Math.hypot(dx, dy) > 8) d.moved = true;

                if (st.s > 1) {
                    st.x = d.ox + dx;
                    st.y = d.oy + dy;
                    this.clampPan();
                    this.render(false);
                    return;
                }

                if (!st.axis && d.moved) st.axis = Math.abs(dx) > Math.abs(dy) ? 'x' : 'y';
                if (st.axis === 'x') {
                    const last = Alpine.store('photo').list.length - 1;
                    const atEdge = (st.i === 0 && dx > 0) || (st.i === last && dx < 0);
                    st.drag = atEdge ? dx * 0.3 : dx;
                    this.render(false);
                }
            },

            up(e) {
                if (!st.pointers.has(e.pointerId)) return;
                st.pointers.delete(e.pointerId);

                if (st.pinch) {
                    // Cubitan selesai: satu jari yang tersisa melanjutkan sebagai geser, tanpa lompatan.
                    if (st.pointers.size === 1) {
                        const [rest] = [...st.pointers.values()];
                        st.down = { x: rest.x, y: rest.y, t: Date.now(), ox: st.x, oy: st.y, moved: true };
                    }
                    if (st.pointers.size === 0) st.pinch = null;
                    if (st.s < 1.03) { st.s = 1; st.x = 0; st.y = 0; }
                    this.render(true);
                    return;
                }

                const d = st.down;
                if (st.pointers.size > 0 || !d) return;
                st.down = null;
                const elapsed = Date.now() - d.t;

                if (st.axis === 'x') {
                    const b = this.box();
                    const fast = Math.abs(st.drag) > 30 && Math.abs(st.drag) / Math.max(elapsed, 1) > 0.5;
                    const far = Math.abs(st.drag) > Math.max(50, b.width * 0.18);
                    this.goTo(st.i + (fast || far ? (st.drag < 0 ? 1 : -1) : 0));
                    st.axis = null;
                    return;
                }
                st.axis = null;

                if (!d.moved && elapsed < 350) {
                    const now = Date.now();
                    const prev = st.lastTap;
                    if (prev && now - prev.t < 320 && Math.hypot(e.clientX - prev.x, e.clientY - prev.y) < 36) {
                        this.zoomAt(this.rel(e), st.s > 1 ? 1 : DOUBLE_TAP_SCALE);
                        this.render(true);
                        st.lastTap = null;
                    } else {
                        st.lastTap = { t: now, x: e.clientX, y: e.clientY };
                    }
                }
            },
        };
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