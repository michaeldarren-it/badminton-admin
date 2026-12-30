<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#0a7146">

        <title>{{ config('app.name', 'PB Hura Hore Admin') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700|graduate:400&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-white font-sans text-gray-900 antialiased">
        <div class="grid min-h-screen grid-rows-[auto_1fr] lg:grid-cols-[1.2fr_1fr] lg:grid-rows-1">
            <a href="/" class="relative flex h-60 items-center justify-center overflow-hidden bg-court-600 lg:h-auto">
                <x-court-lines class="absolute left-1/2 top-1/2 w-[180%] max-w-none -translate-x-1/2 -translate-y-1/2 -rotate-12 sm:w-[125%] lg:w-[170%]" />
                <img src="{{ asset('FINAL LOGO PB HURA HORE-01.jpg.jpeg') }}" alt="PB Hura Hore" width="320" height="320"
                     class="relative h-48 w-48 rounded-full border-4 border-gray-900 bg-white object-contain p-2 lg:h-80 lg:w-80">
            </a>

            <main class="flex items-start justify-center px-6 py-10 lg:items-center">
                <div class="w-full max-w-sm">
                    {{ $slot }}
                </div>
            </main>
        </div>
    </body>
</html>
