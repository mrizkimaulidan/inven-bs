<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, shrink-to-fit=no" />
    <title>Masuk &mdash; {{ config('app.name') }}</title>

    <x-theme-init />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- General CSS Files -->
    <link rel="stylesheet" href="{{ asset('modules/bootstrap/css/bootstrap.min.css') }}" />
    <link rel="stylesheet" href="{{ asset('modules/fontawesome/css/all.min.css') }}" />

    <!-- Template CSS -->
    <link rel="stylesheet" href="{{ asset('css/style.css') }}" />
    <link rel="stylesheet" href="{{ asset('css/components.css') }}" />
    <link rel="stylesheet" href="{{ asset('css/custom.css') }}" />

    @stack('styles')
    @livewireStyles
</head>
<body>
    <div id="app">
        <section class="section">
            <div class="container mt-5">{{ $slot }}</div>
        </section>
    </div>

    @livewireScripts

    @stack('scripts')
</body>
</html>
