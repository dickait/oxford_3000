<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">

        <!-- Primary SEO Meta Tags -->
        <title inertia>{{ config('app.name', 'VOCAB') }} — Platform Gamifikasi Penguasaan Kosakata Bahasa Inggris</title>
        <meta name="title" content="VOCAB — Platform Gamifikasi Penguasaan Kosakata Bahasa Inggris">
        <meta name="description" content="Kuasai ribuan kosakata bahasa Inggris dari level pemula (A1) hingga mahir (C2) secara seru dan efektif melalui metode Spaced Repetition (SRS), game arcade Spell Blaster, audio pengucapan native, dan Pokédex kamus pintar.">
        <meta name="keywords" content="kosakata bahasa inggris, belajar vocab inggris, cefr inggris a1 a2 b1 b2 c1 c2, flashcard bahasa inggris, game belajar bahasa inggris, spell blaster, vocab master, kamus kosakata inggris, spaced repetition bahasa inggris">
        <meta name="author" content="VOCAB Platform">
        <meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1">
        <link rel="canonical" href="{{ url()->current() }}">

        <!-- Open Graph / Facebook -->
        <meta property="og:type" content="website">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:site_name" content="VOCAB">
        <meta property="og:title" content="VOCAB — Platform Gamifikasi Penguasaan Kosakata Bahasa Inggris">
        <meta property="og:description" content="Tingkatkan penguasaan kosakata bahasa Inggris Anda dari level A1 hingga C2 dengan kuis interaktif, game seru, audio native, dan pelacakan progres berbasis Spaced Repetition.">
        <meta property="og:image" content="{{ asset('assets/images/logo.webp') }}">
        <meta property="og:image:width" content="512">
        <meta property="og:image:height" content="512">
        <meta property="og:image:alt" content="Logo VOCAB — Platform Gamifikasi Penguasaan Kosakata Bahasa Inggris">
        <meta property="og:locale" content="id_ID">

        <!-- Twitter / X -->
        <meta name="twitter:card" content="summary">
        <meta name="twitter:url" content="{{ url()->current() }}">
        <meta name="twitter:title" content="VOCAB — Platform Gamifikasi Penguasaan Kosakata Bahasa Inggris">
        <meta name="twitter:description" content="Belajar kosakata bahasa Inggris level A1–C2 makin seru dengan sistem Spaced Repetition, mini-game Spell Blaster, dan kamus Pokédex lengkap.">
        <meta name="twitter:image" content="{{ asset('assets/images/logo.webp') }}">

        <!-- Favicon & Touch Icons -->
        <link rel="icon" type="image/webp" href="/assets/images/logo.webp">
        <link rel="shortcut icon" type="image/webp" href="/assets/images/logo.webp">
        <link rel="apple-touch-icon" href="/assets/images/logo.webp">

        <!-- PWA / Mobile Browser Fullscreen & Status Bar Meta -->
        <meta name="theme-color" content="#020617">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <meta name="apple-mobile-web-app-title" content="VOCAB">
        <link rel="manifest" href="/manifest.json">

        <!-- Structured Data (JSON-LD) for Educational WebApplication -->
        <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => ['WebApplication', 'EducationalApplication'],
            'name' => 'VOCAB',
            'alternateName' => 'Platform Gamifikasi Penguasaan Kosakata Bahasa Inggris',
            'description' => 'Platform gamifikasi interaktif untuk menguasai ribuan kosakata bahasa Inggris berdasarkan standar CEFR (A1, A2, B1, B2, C1, C2) menggunakan metode Spaced Repetition System (SRS), game edukasi arcade, dan pelacakan progres belajar.',
            'applicationCategory' => 'EducationalApplication',
            'operatingSystem' => 'All',
            'offers' => [
                '@type' => 'Offer',
                'price' => '0',
                'priceCurrency' => 'IDR',
            ],
            'featureList' => [
                'Katalog Kosakata Komprehensif CEFR (A1, A2, B1, B2, C1, C2)',
                'Metode Spaced Repetition System (SRS)',
                'Game Arcade Spell Blaster',
                'Pokédex Kamus Kosakata Pintar',
                'Audio Pengucapan Native (US/UK)',
                'Statistik & Kalender Aktivitas Belajar Harian',
                'Sistem XP, Level, dan Daily Streak',
            ],
            'inLanguage' => ['id', 'en'],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) !!}
        </script>

        <!-- Scripts -->
        @routes
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
