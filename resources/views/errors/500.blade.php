<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gangguan Sementara — Warung Kangkin</title>
    @vite(['resources/css/app.css'])
</head>
<body data-theme="kangkin" class="flex min-h-dvh items-center justify-center bg-base-100 p-6 text-base-content">
    <div class="w-full max-w-sm text-center">
        <span class="mx-auto mb-4 grid size-20 place-items-center rounded-full bg-accent/10 text-primary">
            <x-shop.icon name="alert" class="size-10" />
        </span>
        <h1 class="text-xl font-extrabold">Sedang ada gangguan</h1>
        <p class="mb-6 mt-2 text-sm text-base-content/65">Sistem mengalami kendala singkat. Coba lagi beberapa saat lagi.</p>
        <a href="/" class="shop-btn shop-btn-primary w-full">Kembali ke beranda</a>
    </div>
</body>
</html>