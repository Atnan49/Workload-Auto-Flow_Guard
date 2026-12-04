{{--
INSTRUKSI WIBI (Branch: feat/frontend-ui)
---------------------------------------------------------------------------
Blade Component: <x-load-meter :percent="0" :amber="65" :red="85" />
- Progress bar kognitif responsif dengan marker garis batas amber & red threshold.
--}}
@props([
    'percent' => 0,
    'amber' => 65,
    'red' => 85,
    'showLabel' => false,
    'size' => 'md',
])

@php
    $pct = max(0, min(100, (int) $percent));
    $amberPos = max(5, min(95, (int) $amber));
    $redPos = max($amberPos + 2, min(98, (int) $red));

    $barColor = match (true) {
        $pct >= $redPos => 'var(--wg-open)',
        $pct >= $amberPos => 'var(--wg-amber)',
        default => 'var(--wg-closed)',
    };

    $trackHeight = $size === 'sm' ? 'h-1.5' : 'h-2';
@endphp

<div {{ $attributes->merge(['class' => 'w-full']) }}>
    @if($showLabel)
        <div class="mb-1 flex items-center justify-between text-[11px] font-semibold">
            <span style="color: var(--wg-text-secondary);">Beban Kognitif</span>
            <span class="font-mono" style="color: {{ $barColor }};">{{ $pct }}%</span>
        </div>
    @endif
    <div
        class="relative w-full overflow-hidden rounded-full {{ $trackHeight }}"
        style="background-color: var(--wg-subtle);"
        title="Beban {{ $pct }}% (Amber: {{ $amberPos }}%, Red: {{ $redPos }}%)"
    >
        <div
            class="h-full rounded-full transition-all duration-300"
            style="width: {{ $pct }}%; background-color: {{ $barColor }};"
        ></div>
        {{-- Marker threshold Amber --}}
        <span
            class="pointer-events-none absolute inset-y-0 w-0.5 opacity-70"
            style="left: {{ $amberPos }}%; background-color: var(--wg-amber);"
        ></span>
        {{-- Marker threshold Red --}}
        <span
            class="pointer-events-none absolute inset-y-0 w-0.5 opacity-80"
            style="left: {{ $redPos }}%; background-color: var(--wg-open);"
        ></span>
    </div>
</div>
