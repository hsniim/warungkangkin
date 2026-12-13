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