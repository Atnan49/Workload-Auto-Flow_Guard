{{--
Apple Health style circular gauge ring for Member cards & Workspace capacity.
--}}
@props([
    'percent' => 0,
    'amber' => 65,
    'red' => 85,
    'size' => 48,
])

@php
    $pct = max(0, min(100, (int) $percent));
    $ringColor = match (true) {
        $pct >= (int) $red => 'var(--wg-open)',
        $pct >= (int) $amber => 'var(--wg-amber)',
        $pct >= 45 => '#0066CC',
        default => 'var(--wg-closed)',
    };
    $radius = 18;
    $circumference = 2 * pi() * $radius;
    $offset = $circumference * (1 - ($pct / 100));
@endphp

<div
    {{ $attributes->merge(['class' => 'relative inline-flex shrink-0 items-center justify-center']) }}
    style="width: {{ $size }}px; height: {{ $size }}px;"
>
    <svg viewBox="0 0 44 44" class="h-full w-full -rotate-90">
        <circle
            cx="22" cy="22" r="{{ $radius }}"
            fill="none"
            stroke="var(--wg-subtle)"
            stroke-width="4"
        />
        <circle
            cx="22" cy="22" r="{{ $radius }}"
            fill="none"
            stroke="{{ $ringColor }}"
            stroke-width="4"
            stroke-linecap="round"
            stroke-dasharray="{{ number_format($circumference, 2, '.', '') }}"
            stroke-dashoffset="{{ number_format($offset, 2, '.', '') }}"
            class="transition-all duration-300"
        />
    </svg>
    <span class="absolute text-[11px] font-semibold leading-none" style="color: var(--wg-text-primary);">
        {{ $pct }}%
    </span>
</div>
