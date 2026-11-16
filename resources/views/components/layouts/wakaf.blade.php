<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pembayaran Wakaf - LWS</title>
    <link rel="icon" href="{{ asset('images/lws.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="font-sans antialiased bg-slate-50">
    <main class="max-w-2xl mx-auto px-4 py-8">
        <a href="{{ route('donation') }}" wire:navigate class="text-emerald-700 font-semibold">← Kembali ke Beranda</a>
        <header class="my-6">
            <h1 class="text-2xl font-bold text-emerald-800">Pembayaran Wakaf</h1>
            <p class="text-sm text-slate-500 mt-2">Periksa ringkasan, lakukan transfer, lalu unggah bukti pembayaran.</p>
        </header>
        <div class="bg-white rounded-2xl shadow-sm border border-emerald-100 overflow-hidden">{{ $slot }}</div>
    </main>
    @livewireScriptConfig
</body>
</html>
