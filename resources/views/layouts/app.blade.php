{{--
INSTRUKSI WIBI (Branch: feat/frontend-ui)
---------------------------------------------------------------------------
Kustomisasi App Shell Layout WafGuard (tanpa template siap pakai):
- Navbar responsif (desktop + mobile drawer Alpine.js) menghubungkan:
  /, /lapor, /cs-desk, /control-room, /workspace, /audit, /settings.
- Tampilkan indikator mode aktif (Demo Sandbox vs NusaShop Live) & Simulated Clock.
- Pastikan tetap merender {{ $slot }} beserta @vite & @livewireStyles/@livewireScripts.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <title>{{ $title ?? config('app.name') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @livewireStyles
    </head>
    <body>
        {{ $slot }}

        @livewireScripts
    </body>
</html>
