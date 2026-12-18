@props(['title' => 'Masuk'])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
    <div class="pointer-events-none fixed -left-24 top-1/4 size-96 rounded-full bg-soft/60 blur-3xl"></div>
    <div class="pointer-events-none fixed -right-24 bottom-10 size-96 rounded-full bg-corporate/20 blur-3xl"></div>

    <main class="page-enter relative flex min-h-screen items-center justify-center p-4 sm:p-8">
        {{ $slot }}
    </main>

    <x-toast />
</body>
</html>
