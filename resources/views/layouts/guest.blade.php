<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#000000">

        <link rel="icon" href="/favicon.ico" sizes="any">
        <title>{{ config('app.name', 'ACE Badminton Admin') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800|barlow-condensed:800&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-black font-sans text-gray-900 antialiased">
        <div class="grid min-h-screen grid-rows-[auto_1fr] lg:grid-cols-[1.2fr_1fr] lg:grid-rows-1">
            <a href="/" class="relative flex h-60 items-center justify-center overflow-hidden border-b border-gray-200 bg-panel lg:h-auto lg:border-b-0 lg:border-r">
                <x-court-lines class="absolute left-1/2 top-1/2 w-[180%] max-w-none -translate-x-1/2 -translate-y-1/2 -rotate-12 opacity-20 sm:w-[125%] lg:w-[170%]" />
                <img src="{{ asset('icons/ace-mark.png') }}" alt="ACE Badminton Club" width="609" height="640" class="relative h-40 w-auto lg:h-80">
            </a>

            <main class="flex items-start justify-center px-6 py-10 lg:items-center">
                <div class="w-full max-w-sm">
                    {{ $slot }}
                </div>
            </main>
        </div>
    </body>
</html>
