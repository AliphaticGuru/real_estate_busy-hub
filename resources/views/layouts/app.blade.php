<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="robots" content="noindex, nofollow">

        <x-theme-script />

        <title>{{ isset($title) && $title !== '' ? $title . ' · ' : '' }}{{ config('app.name') }}</title>

        <!-- Styles -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @livewireStyles
    </head>
    <body class="antialiased font-sans bg-surface-muted text-text">
        <x-demo-banner />
        <div class="flex min-h-screen flex-col {{ config('demo.enabled') ? 'pt-24' : 'pt-16' }}">
            <x-site-nav />

            <!-- Page Heading -->
            @if (isset($header))
                <header class="border-b border-border bg-surface">
                    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endif

            <!-- Page Content -->
            <main class="flex-1">
                {{ $slot }}
            </main>

            <x-site-footer />
        </div>

        @livewireScripts
    </body>
</html>
