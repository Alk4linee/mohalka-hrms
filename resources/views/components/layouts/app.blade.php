@props(['title' => 'Dashboard', 'breadcrumbs' => []])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
    <x-sidebar />

    <div class="min-h-screen transition-[padding] duration-300"
         x-data :class="$store.sidebar.collapsed ? 'lg:pl-24' : 'lg:pl-[19.5rem]'">
        <x-navbar :breadcrumbs="$breadcrumbs" />

        <main class="page-enter px-4 pb-10 pt-4 sm:px-6 lg:px-8">
            {{ $slot }}
        </main>

        <footer class="px-4 pb-6 text-center text-xs text-corporate/80 sm:px-6 lg:px-8">
            &copy; {{ now()->year }} Mohalka Company · {{ config('app.name') }}
        </footer>
    </div>

    <x-toast />
    <x-confirm-delete />
    @stack('scripts')
</body>
</html>
