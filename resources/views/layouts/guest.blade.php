<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.partials.head', ['title' => null])
</head>
<body class="min-h-screen bg-canvas font-sans text-sm text-ink antialiased">
    <div class="relative flex min-h-screen flex-col items-center justify-center px-4 py-10">
        <div class="absolute end-4 top-4">
            <x-ui.theme-toggle />
        </div>

        <x-ui.logo class="mb-6" />

        <div class="w-full max-w-md rounded-card border border-line bg-surface p-6 shadow-sm sm:p-8">
            {{ $slot }}
        </div>
    </div>
</body>
</html>
