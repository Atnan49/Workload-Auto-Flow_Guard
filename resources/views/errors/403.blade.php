@php
    $user = auth()->user();
    $homeUrl = $user
        ? route(\App\Services\WorkspaceContext::homeRouteFor($user))
        : route('home');
    $ctaLabel = $user ? 'Kembali ke Workspace Saya' : 'Kembali ke Beranda';
@endphp
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>403 Akses Dibatasi - WafGuard</title>
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=1">
        <script>
            (function () {
                try {
                    if (localStorage.getItem('wafguard_theme') === 'night') {
                        document.documentElement.classList.add('dark');
                    }
                } catch (e) {}
            })();
        </script>
        @vite(['resources/css/app.css'])
    </head>
    <body class="min-h-screen flex items-center justify-center p-6">
        <main class="wg-panel w-full max-w-md p-7 space-y-4">
            <div class="font-mono text-xs font-semibold" style="color: var(--wg-open);">
                HTTP 403 · AKSES DIBATASI PERAN
            </div>
            <h1 class="text-xl font-semibold tracking-tight" style="color: var(--wg-text-primary);">
                Halaman ini khusus untuk peran lain
            </h1>
            <p class="text-[13px] leading-relaxed" style="color: var(--wg-text-secondary);">
                {{ $exception->getMessage() ?: 'Akun Anda tidak memiliki izin untuk membuka halaman ini. Kembali ke halaman kerja utama sesuai peran Anda.' }}
            </p>
            <div class="flex flex-wrap items-center gap-2.5 pt-2">
                <a href="{{ $homeUrl }}" class="wg-btn-primary">
                    {{ $ctaLabel }}
                </a>
                <a href="{{ route('portal') }}" class="wg-btn-secondary">
                    Portal Pelapor
                </a>
            </div>
        </main>
    </body>
</html>
