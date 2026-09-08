<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">

        <!-- Favicon -->
        <link rel="icon" type="image/webp" href="/assets/images/logo.webp">
        <link rel="shortcut icon" type="image/webp" href="/assets/images/logo.webp">

        <!-- PWA / Mobile Browser Fullscreen & Status Bar Meta -->
        <meta name="theme-color" content="#020617">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <meta name="apple-mobile-web-app-title" content="VOCAB">
        <link rel="manifest" href="/manifest.json">
        <link rel="apple-touch-icon" href="/assets/images/logo.webp">

        <title inertia>{{ config('app.name', 'VOCAB') }}</title>

        <!-- Scripts -->
        @routes
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
