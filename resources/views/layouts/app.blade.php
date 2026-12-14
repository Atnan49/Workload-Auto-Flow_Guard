{{--
INSTRUKSI WIBI (Branch: feat/frontend-ui)
---------------------------------------------------------------------------
App Shell Layout WafGuard (berdasarkan UIUXWAFGUARD.figcraft):
- Navbar responsif (desktop segmented control + mobile drawer Alpine.js + mobile bottom bar)
- Indikator mode aktif (Demo Sandbox vs Company Live) & Simulated Clock
- Toggle Daylight / NightShift OLED
- Tetap merender {{ $slot }}, @vite, @livewireStyles, @livewireScripts.
--}}
@php
    $routeName = request()->route()?->getName() ?? '';
    $user = auth()->user();

    $hasWorkspaceTable = \Illuminate\Support\Facades\Schema::hasTable('workspaces');
    $activeWorkspace = null;
    if ($hasWorkspaceTable) {
        if ($user) {
            if (session()->has('active_workspace_id')) {
                $activeWorkspace = \App\Models\Workspace::where('id', session('active_workspace_id'))
                    ->where(function ($q) use ($user): void {
                        $q->where('owner_user_id', $user->id)
                            ->orWhereHas('members', fn ($mq) => $mq->where('user_id', $user->id));
                    })
                    ->first();
            }
            if (! $activeWorkspace) {
                $activeWorkspace = \App\Models\Workspace::where('owner_user_id', $user->id)->first()
                    ?? $user->member?->workspace;
            }
        } elseif ($routeName === 'portal' && request()->route('slug')) {
            $activeWorkspace = \App\Models\Workspace::where('slug', request()->route('slug'))->first();
        }
    }

    $tenantName = $activeWorkspace?->name ?? 'WafGuard';
    $hasMembersTable = $activeWorkspace && \Illuminate\Support\Facades\Schema::hasTable('members');
    $standbyCount = $hasMembersTable
        ? \App\Models\Member::where('workspace_id', $activeWorkspace->id)->where('is_standby', true)->count()
        : 0;
    $memberCount = $hasMembersTable
        ? \App\Models\Member::where('workspace_id', $activeWorkspace->id)->count()
        : 0;

    $isLanding = $routeName === 'home';
    $isAuthPage = in_array($routeName, ['login', 'register'], true);
    $isOnboarding = $routeName === 'onboarding';
    $isPortal = $routeName === 'portal';
    $isGuestPortal = $isPortal && ! $user;

    $roleVal = $user?->role?->value;
    $userRoleLabel = match ($roleVal) {
        'lead' => 'Lead',
        'cs' => 'CS',
        'member' => 'Anggota',
        default => 'Tamu',
    };
    $userDisplay = $user ? "{$user->name} | {$userRoleLabel}" : 'Masuk Tim';
    $userInitial = mb_strtoupper(mb_substr($user?->name ?? 'W', 0, 1));
    $workspaceHomeRoute = \App\Services\WorkspaceContext::homeRouteFor($user);
    $logoUrl = (! $isLanding && ! $isAuthPage && ! $isPortal && $user)
        ? route($workspaceHomeRoute)
        : route('home');

    $navItems = [
        ['route' => 'control-room', 'label' => 'Control Room', 'short' => 'Control', 'visible' => in_array($roleVal, ['lead', 'cs'], true)],
        ['route' => 'cs-desk', 'label' => 'Meja CS', 'short' => 'Meja CS', 'visible' => in_array($roleVal, ['lead', 'cs'], true)],
        ['route' => 'workspace', 'label' => 'Workspace', 'short' => 'Focus', 'visible' => in_array($roleVal, ['lead', 'cs', 'member'], true)],
        ['route' => 'audit', 'label' => 'Audit', 'short' => 'Audit', 'visible' => $roleVal === 'lead'],
        ['route' => 'settings', 'label' => 'Pengaturan', 'short' => 'Atur', 'visible' => $roleVal === 'lead'],
    ];
    $visibleNavItems = array_values(array_filter($navItems, fn (array $item): bool => (bool) $item['visible']));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? 'WafGuard - Human Circuit Breaker & Cognitive Load Balancer' }}</title>

        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=1">
        <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=1">

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@400;500;600;700&family=Ubuntu+Sans+Mono:wght@400;600&display=swap" rel="stylesheet">

        <script>
            (function () {
                try {
                    if (localStorage.getItem('wafguard_theme') === 'night') {
                        document.documentElement.classList.add('dark');
                    }
                } catch (e) {}
            })();
        </script>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body
        x-data="{
            mobileMenuOpen: false,
            theme: window.wafguardTheme ? window.wafguardTheme.get() : 'daylight',
            setTheme(mode) {
                this.theme = window.wafguardTheme ? window.wafguardTheme.set(mode) : mode;
            }
        }"
        @wafguard-theme-changed.window="theme = $event.detail"
        x-on:livewire:navigated.window="mobileMenuOpen = false"
        @keydown.escape.window="mobileMenuOpen = false"
        class="min-h-screen antialiased transition-colors duration-200"
    >
        {{-- Top Navigation Bar --}}
        <header
            class="sticky top-0 z-40 {{ $isLanding ? '' : 'wg-topbar' }}"
            @if($isLanding)
                style="background-color: var(--wg-surface); border-bottom: 1px solid var(--wg-landing-rule);"
            @endif
        >
            <div class="mx-auto flex h-16 max-w-[1440px] items-center justify-between gap-4 {{ $isLanding ? 'px-5 sm:px-10 lg:px-[120px]' : 'px-4 sm:px-6 lg:px-10' }}">
                {{-- Brand Lockup --}}
                <div class="flex items-center gap-3 min-w-0">
                    <a href="{{ $logoUrl }}" wire:navigate class="flex items-center gap-2.5 shrink-0">
                        <span
                            class="flex h-8 w-8 items-center justify-center rounded-lg shrink-0"
                            style="background-color: #0066CC;"
                        >
                            {{-- WafGuard 270-degree Guard Ring SVG --}}
                            <svg viewBox="0 0 24 24" class="h-[18px] w-[18px]" fill="none" aria-hidden="true">
                                <path
                                    d="M12 4.5a7.5 7.5 0 1 0 7.5 7.5"
                                    stroke="#FFFFFF"
                                    stroke-width="3.2"
                                    stroke-linecap="round"
                                />
                                <circle cx="17.5" cy="6.5" r="1.8" fill="#FFFFFF" />
                            </svg>
                        </span>
                        <span class="text-base font-semibold tracking-tight" style="color: var(--wg-text-primary);">
                            WafGuard
                        </span>
                    </a>

                    @if($isAuthPage)
                        <span class="hidden sm:inline text-[13px] font-medium" style="color: var(--wg-text-secondary);">
                            Akses Workspace
                        </span>
                    @elseif(! $isLanding)
                        <span
                            class="hidden sm:inline-flex items-center rounded px-2.5 py-1 text-[11px] font-semibold truncate max-w-[160px]"
                            style="background-color: var(--wg-subtle); color: var(--wg-text-secondary);"
                        >
                            {{ $tenantName }}
                        </span>
                    @endif
                </div>

                {{-- Center Navigation by Surface Type --}}
                @if($isOnboarding)
                    <div class="hidden md:flex items-center gap-2 text-[12px] font-medium" style="color: var(--wg-text-secondary);">
                        <span class="rounded-md px-2.5 py-1 font-semibold" style="background-color: var(--wg-brand-soft); color: var(--wg-brand-soft-text);">
                            Langkah 2 dari 2
                        </span>
                        <span>Setup Anggota Awal</span>
                    </div>
                @elseif(! $isLanding && ! $isAuthPage && ! $isPortal && count($visibleNavItems) > 1)
                    <nav class="hidden lg:flex items-center wg-segmented" aria-label="Navigasi Utama">
                        @foreach($visibleNavItems as $item)
                            @php
                                $isActive = $routeName === $item['route'];
                                $url = route($item['route'], $item['params'] ?? []);
                            @endphp
                            <a
                                href="{{ $url }}"
                                wire:navigate
                                @if($isActive) aria-current="page" @endif
                                class="wg-segmented-item {{ $isActive ? 'wg-segmented-item-active' : '' }}"
                            >
                                {{ $item['label'] }}
                            </a>
                        @endforeach
                    </nav>
                @endif

                {{-- Right Utilities --}}
                <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                    @if($isLanding)
                        <nav class="hidden md:flex items-center gap-8" aria-label="Navigasi Landing">
                            <a href="#cara-kerja" class="text-sm font-medium hover:opacity-75" style="color: var(--wg-text-secondary);">
                                Cara Kerja
                            </a>
                            <a href="#integrasi" class="text-sm font-medium hover:opacity-75" style="color: var(--wg-text-secondary);">
                                Integrasi
                            </a>
                            <a href="{{ route('portal') }}" wire:navigate class="text-sm font-medium hover:opacity-75" style="color: var(--wg-text-secondary);">
                                Portal Lapor
                            </a>
                            @if($user)
                                <a
                                    href="{{ route($workspaceHomeRoute) }}"
                                    wire:navigate
                                    class="inline-flex items-center justify-center rounded-lg px-5 py-2 text-sm font-semibold text-white hover:opacity-95"
                                    style="background-color: #0066CC;"
                                >
                                    Workspace
                                </a>
                            @else
                                <a
                                    href="{{ route('login') }}"
                                    wire:navigate
                                    class="inline-flex items-center justify-center rounded-lg px-5 py-2 text-sm font-semibold hover:opacity-90"
                                    style="background-color: var(--wg-landing-alt); color: var(--wg-text-primary); border: 1px solid var(--wg-border);"
                                >
                                    Masuk
                                </a>
                            @endif
                        </nav>

                        <button
                            type="button"
                            @click="mobileMenuOpen = !mobileMenuOpen"
                            aria-expanded="false"
                            :aria-expanded="mobileMenuOpen.toString()"
                            class="md:hidden inline-flex h-9 w-9 items-center justify-center rounded-lg cursor-pointer"
                            style="background-color: var(--wg-subtle); color: var(--wg-text-primary);"
                            aria-label="Buka menu navigasi"
                        >
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path data-menu-icon="open" x-show="!mobileMenuOpen" stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                                <path data-menu-icon="close" x-show="mobileMenuOpen" x-cloak stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    @elseif($isAuthPage)
                        <a href="{{ route('home') }}" wire:navigate class="hidden sm:inline-flex wg-btn-secondary py-2 px-3.5 text-[13px]">
                            Kembali ke Beranda
                        </a>
                        <a
                            href="{{ route('portal') }}"
                            wire:navigate
                            class="hidden sm:inline-flex items-center rounded-lg px-3.5 py-2 text-[13px] font-semibold"
                            style="background-color: var(--wg-brand-soft); color: var(--wg-brand-soft-text);"
                        >
                            Portal Pelapor
                        </a>
                        <button
                            type="button"
                            @click="mobileMenuOpen = !mobileMenuOpen"
                            aria-expanded="false"
                            :aria-expanded="mobileMenuOpen.toString()"
                            class="sm:hidden inline-flex h-11 w-11 items-center justify-center rounded-lg"
                            style="background-color: var(--wg-subtle); color: var(--wg-text-primary);"
                            aria-label="Buka menu navigasi"
                        >
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path data-menu-icon="open" x-show="!mobileMenuOpen" stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                                <path data-menu-icon="close" x-show="mobileMenuOpen" x-cloak stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    @elseif($isPortal)
                        {{-- Daylight / NightShift Toggle on Public Portal --}}
                        <div class="hidden sm:inline-flex wg-segmented !p-1" role="group" aria-label="Mode Tampilan">
                            <button
                                type="button"
                                @click="setTheme('daylight')"
                                :aria-pressed="(theme === 'daylight').toString()"
                                :class="theme === 'daylight' ? 'wg-segmented-item-active' : ''"
                                class="wg-segmented-item !px-2.5 !py-1 !text-[11px]"
                            >
                                Siang
                            </button>
                            <button
                                type="button"
                                @click="setTheme('night')"
                                :aria-pressed="(theme === 'night').toString()"
                                :class="theme === 'night' ? 'wg-segmented-item-active' : ''"
                                class="wg-segmented-item !px-2.5 !py-1 !text-[11px]"
                            >
                                Malam
                            </button>
                        </div>

                        @if($user)
                            <a
                                href="{{ route($workspaceHomeRoute) }}"
                                wire:navigate
                                class="wg-btn-secondary !min-h-[38px] !py-1.5 !px-3.5 !text-[13px]"
                            >
                                Kembali ke Workspace
                            </a>
                        @else
                            <a href="{{ route('home') }}" wire:navigate class="hidden sm:inline-flex wg-btn-secondary !min-h-[38px] !py-1.5 !px-3.5 !text-[13px]">
                                Beranda
                            </a>
                            <a
                                href="{{ route('login') }}"
                                wire:navigate
                                class="inline-flex items-center gap-2 rounded-lg px-3.5 py-2 text-[13px] font-semibold"
                                style="background-color: var(--wg-subtle); color: var(--wg-text-primary);"
                            >
                                Masuk Tim
                            </a>
                        @endif
                    @else
                        @if($isOnboarding)
                            <a
                                href="{{ route('control-room') }}"
                                wire:navigate
                                class="hidden sm:inline-flex wg-btn-secondary !min-h-[38px] !py-1.5 !px-3.5 !text-[13px]"
                            >
                                Lewati ke Control Room
                            </a>
                        @elseif($standbyCount > 0)
                            <div
                                class="hidden xl:inline-flex items-center rounded-md px-2.5 py-1 text-[11px] font-semibold"
                                style="background-color: var(--wg-closed-bg); color: var(--wg-closed);"
                            >
                                <span>{{ $standbyCount }} Standby</span>
                            </div>
                        @endif

                        {{-- Daylight / NightShift Toggle --}}
                        <div class="hidden sm:inline-flex wg-segmented !p-1" role="group" aria-label="Mode Tampilan">
                            <button
                                type="button"
                                @click="setTheme('daylight')"
                                :aria-pressed="(theme === 'daylight').toString()"
                                :class="theme === 'daylight' ? 'wg-segmented-item-active' : ''"
                                class="wg-segmented-item !px-2.5 !py-1 !text-[11px]"
                            >
                                Siang
                            </button>
                            <button
                                type="button"
                                @click="setTheme('night')"
                                :aria-pressed="(theme === 'night').toString()"
                                :class="theme === 'night' ? 'wg-segmented-item-active' : ''"
                                class="wg-segmented-item !px-2.5 !py-1 !text-[11px]"
                            >
                                Malam
                            </button>
                        </div>

                        {{-- User Chip / Auth Menu --}}
                        @if($user)
                            <div x-data="{ open: false }" @keydown.escape.window="open = false" class="relative">
                                <button
                                    type="button"
                                    @click="open = !open"
                                    :aria-expanded="open.toString()"
                                    aria-haspopup="menu"
                                    aria-label="Menu akun {{ $userDisplay }}"
                                    class="inline-flex min-h-[40px] min-w-[40px] sm:min-h-0 sm:min-w-0 items-center justify-center gap-2 rounded-lg p-1.5 sm:py-1.5 sm:pl-1.5 sm:pr-3 text-[13px] font-semibold"
                                    style="background-color: var(--wg-subtle); color: var(--wg-text-primary);"
                                >
                                    <span
                                        class="flex h-6 w-6 items-center justify-center rounded-md text-[11px] font-semibold text-white"
                                        style="background-color: var(--wg-brand);"
                                        aria-hidden="true"
                                    >
                                        {{ $userInitial }}
                                    </span>
                                    <span class="hidden sm:inline max-w-[140px] truncate">{{ $userDisplay }}</span>
                                </button>
                                <div
                                    x-show="open"
                                    @click.outside="open = false"
                                    x-transition
                                    x-cloak
                                    role="menu"
                                    class="wg-popover absolute right-0 mt-2 w-56 p-2 z-50"
                                >
                                    <div class="px-3 py-2 text-[11px] border-b" style="border-color: var(--wg-border); color: var(--wg-text-secondary);">
                                        Workspace: <strong style="color: var(--wg-text-primary);">{{ $tenantName }}</strong>
                                    </div>
                                    <a href="{{ route('portal', $activeWorkspace ? ['slug' => $activeWorkspace->slug] : []) }}" wire:navigate @click="open = false" class="mt-1 block rounded-lg px-3 py-2 text-[13px] font-medium hover:opacity-80" style="color: var(--wg-text-primary);">
                                        Portal Pelaporan
                                    </a>
                                    @if($roleVal === 'lead' && $memberCount < 2)
                                        <a href="{{ route('onboarding') }}" wire:navigate @click="open = false" class="block rounded-lg px-3 py-2 text-[13px] font-medium hover:opacity-80" style="color: var(--wg-brand-soft-text);">
                                            Lanjutkan Setup Tim
                                        </a>
                                    @endif
                                    <a href="{{ route('home') }}" wire:navigate @click="open = false" class="block rounded-lg px-3 py-2 text-[13px] font-medium hover:opacity-80" style="color: var(--wg-text-primary);">
                                        Beranda Publik
                                    </a>
                                    <form method="POST" action="{{ \Illuminate\Support\Facades\Route::has('auth.logout') ? route('auth.logout') : route('logout.post') }}">
                                        @csrf
                                        <button type="submit" class="w-full text-left rounded-lg px-3 py-2 text-[13px] font-semibold" style="color: var(--wg-open);">
                                            Keluar
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @else
                            <a
                                href="{{ route('login') }}"
                                wire:navigate
                                class="inline-flex items-center gap-2 rounded-lg px-3.5 py-2 text-[13px] font-semibold"
                                style="background-color: var(--wg-subtle); color: var(--wg-text-primary);"
                            >
                                Masuk Tim
                            </a>
                        @endif

                        {{-- Mobile Hamburger Button --}}
                        @if(! $isPortal)
                            <button
                                type="button"
                                @click="mobileMenuOpen = !mobileMenuOpen"
                                aria-expanded="false"
                                :aria-expanded="mobileMenuOpen.toString()"
                                class="lg:hidden inline-flex h-11 w-11 items-center justify-center rounded-lg"
                                style="background-color: var(--wg-subtle); color: var(--wg-text-primary);"
                                aria-label="Buka menu navigasi"
                            >
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path data-menu-icon="open" x-show="!mobileMenuOpen" stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                                    <path data-menu-icon="close" x-show="mobileMenuOpen" x-cloak stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        @endif
                    @endif
                </div>
            </div>

            {{-- Mobile Drawer (Alpine.js) --}}
            @if($isLanding)
                <div
                    x-show="mobileMenuOpen"
                    x-transition
                    x-cloak
                    @click.outside="mobileMenuOpen = false"
                    class="md:hidden border-t px-5 py-4 space-y-2"
                    style="background-color: var(--wg-surface); border-color: var(--wg-landing-rule);"
                >
                    <a
                        href="#cara-kerja"
                        @click="mobileMenuOpen = false"
                        class="block rounded-lg px-3 py-2.5 text-sm font-medium"
                        style="color: var(--wg-text-primary);"
                    >
                        Cara Kerja
                    </a>
                    <a
                        href="#integrasi"
                        @click="mobileMenuOpen = false"
                        class="block rounded-lg px-3 py-2.5 text-sm font-medium"
                        style="color: var(--wg-text-primary);"
                    >
                        Integrasi
                    </a>
                    <a
                        href="{{ route('portal') }}"
                        wire:navigate
                        @click="mobileMenuOpen = false"
                        class="block rounded-lg px-3 py-2.5 text-sm font-medium"
                        style="color: var(--wg-text-primary);"
                    >
                        Portal Lapor
                    </a>
                    <div class="{{ $user ? '' : 'grid grid-cols-2 gap-2.5' }} pt-2 border-t" style="border-color: var(--wg-landing-rule);">
                        @if($user)
                            <a
                                href="{{ route($workspaceHomeRoute) }}"
                                wire:navigate
                                @click="mobileMenuOpen = false"
                                class="wg-btn-primary block w-full py-2.5 text-center text-sm"
                            >
                                Buka Workspace
                            </a>
                        @else
                            <a
                                href="{{ route('login') }}"
                                wire:navigate
                                @click="mobileMenuOpen = false"
                                class="wg-btn-secondary py-2.5 text-center text-sm"
                            >
                                Masuk
                            </a>
                            <a
                                href="{{ route('register') }}"
                                wire:navigate
                                @click="mobileMenuOpen = false"
                                class="wg-btn-primary py-2.5 text-center text-sm"
                            >
                                Buat Workspace
                            </a>
                        @endif
                    </div>
                </div>
            @elseif($isAuthPage)
                <div
                    x-show="mobileMenuOpen"
                    x-transition
                    x-cloak
                    @click.outside="mobileMenuOpen = false"
                    class="sm:hidden border-t px-4 py-3 space-y-2"
                    style="background-color: var(--wg-surface); border-color: var(--wg-border);"
                >
                    <a
                        href="{{ route('home') }}"
                        wire:navigate
                        @click="mobileMenuOpen = false"
                        class="block rounded-xl px-3 py-2.5 text-[13px] font-semibold"
                        style="background-color: var(--wg-canvas); color: var(--wg-text-primary);"
                    >
                        Kembali ke Beranda
                    </a>
                    <a
                        href="{{ route('portal') }}"
                        wire:navigate
                        @click="mobileMenuOpen = false"
                        class="block rounded-lg px-3 py-2.5 text-[13px] font-semibold"
                        style="background-color: var(--wg-brand-soft); color: var(--wg-brand-soft-text);"
                    >
                        Portal Pelapor
                    </a>
                </div>
            @elseif(! $isPortal)
                <div
                    x-show="mobileMenuOpen"
                    x-transition
                    x-cloak
                    class="lg:hidden border-t px-4 py-3 space-y-2"
                    style="background-color: var(--wg-surface); border-color: var(--wg-border);"
                >
                    @if(count($visibleNavItems) > 0)
                        <div class="grid grid-cols-2 gap-2">
                            @foreach($visibleNavItems as $item)
                                @php
                                    $isActive = $routeName === $item['route'];
                                    $url = route($item['route'], $item['params'] ?? []);
                                @endphp
                                <a
                                    href="{{ $url }}"
                                    wire:navigate
                                    @click="mobileMenuOpen = false"
                                    class="rounded-xl px-3 py-2 text-[13px] font-semibold text-center"
                                    style="background-color: {{ $isActive ? 'var(--wg-brand-soft)' : 'var(--wg-canvas)' }}; color: {{ $isActive ? 'var(--wg-brand-soft-text)' : 'var(--wg-text-primary)' }};"
                                >
                                    {{ $item['label'] }}
                                </a>
                            @endforeach
                        </div>
                    @endif
                    <div class="flex items-center justify-between pt-2 border-t" style="border-color: var(--wg-border);">
                        <span class="text-xs font-semibold" style="color: var(--wg-text-secondary);">Mode Tampilan</span>
                        <div class="wg-segmented !p-1">
                            <button type="button" @click="setTheme('daylight')" :class="theme === 'daylight' ? 'wg-segmented-item-active' : ''" class="wg-segmented-item !px-3 !py-1 !text-[11px]">Siang</button>
                            <button type="button" @click="setTheme('night')" :class="theme === 'night' ? 'wg-segmented-item-active' : ''" class="wg-segmented-item !px-3 !py-1 !text-[11px]">Malam</button>
                        </div>
                    </div>
                </div>
            @endif
        </header>

        {{-- Main Slot --}}
        @if($isLanding)
            <main class="w-full overflow-x-hidden">
                {{ $slot }}
            </main>
        @else
            <main class="mx-auto max-w-[1440px] px-4 py-5 sm:px-6 lg:px-10 pb-24 lg:pb-10 overflow-x-hidden">
                {{ $slot }}
            </main>
        @endif

        {{-- Mobile Bottom Navigation Bar (filtered visible items first) --}}
        @if(! $isLanding && ! $isAuthPage && ! $isOnboarding && ! $isPortal && count($visibleNavItems) > 1)
            <nav
                class="lg:hidden fixed bottom-3 inset-x-3 z-30 flex items-center justify-around rounded-xl p-1.5 wg-popover"
                aria-label="Navigasi Bawah"
            >
                @foreach(array_slice($visibleNavItems, 0, 4) as $item)
                    @php
                        $isActive = $routeName === $item['route'];
                        $url = route($item['route'], $item['params'] ?? []);
                    @endphp
                    <a
                        href="{{ $url }}"
                        wire:navigate
                        @if($isActive) aria-current="page" @endif
                        class="flex-1 rounded-lg py-2.5 text-center text-xs font-semibold"
                        style="background-color: {{ $isActive ? 'var(--wg-brand)' : 'transparent' }}; color: {{ $isActive ? '#FFFFFF' : 'var(--wg-text-secondary)' }};"
                    >
                        {{ $item['short'] }}
                    </a>
                @endforeach
            </nav>
        @endif

        <script>
            if (!window.__wgPwToggleBound) {
                window.__wgPwToggleBound = true;
                document.addEventListener('click', function (event) {
                    var btn = event.target && event.target.closest ? event.target.closest('[data-pw-toggle]') : null;
                    if (!btn) return;
                    var targetId = btn.getAttribute('data-pw-target');
                    var input = targetId ? document.getElementById(targetId) : null;
                    if (!input) return;
                    var nextShown = input.type === 'password';
                    input.type = nextShown ? 'text' : 'password';
                    btn.setAttribute('data-pw-shown', nextShown ? 'true' : 'false');
                    btn.setAttribute('aria-pressed', nextShown ? 'true' : 'false');
                    btn.setAttribute('aria-label', nextShown ? 'Sembunyikan kata sandi' : 'Lihat kata sandi');
                });
            }
        </script>
        @livewireScripts
    </body>
</html>
