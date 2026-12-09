<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title inertia>{{ $page['props']['organization']['shortName'] ?? config('app.name') }}</title>
    @php($organization = $page['props']['organization'] ?? [])
    @if (! empty($organization['primaryColor']))
        {{-- Warna utama dari pengaturan organisasi (OSR-09); nilainya sudah divalidasi sebagai #RRGGBB. --}}
        <style>:root { --primary: {{ $organization['primaryColor'] }}; --primary-foreground: {{ $organization['primaryForeground'] }}; --sidebar-primary: {{ $organization['primaryColor'] }}; --sidebar-primary-foreground: {{ $organization['primaryForeground'] }}; }</style>
    @endif
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/app.tsx'])
    @inertiaHead
</head>
<body>
    @inertia
</body>
</html>