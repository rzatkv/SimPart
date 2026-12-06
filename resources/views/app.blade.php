<!DOCTYPE html>
<html lang="fa" dir="rtl">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="سیم‌پارت — فروشگاه آنلاین سیم‌کارت؛ سیم‌کارت‌های دائمی و اعتباری و شماره‌های رند اپراتورهای همراه اول، ایرانسل، رایتل و شاتل موبایل.">
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
        <meta name="theme-color" content="#7c3aed">
        <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-title" content="سیم‌پارت">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">

        <title inertia>سیم‌پارت | فروشگاه آنلاین سیم‌کارت</title>

        @vite(['resources/js/app.js'])
        @inertiaHead
    </head>
    <body>
        @inertia
    </body>
</html>
