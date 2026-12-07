{{--
INSTRUKSI WIBI (Branch: feat/frontend-ui)
---------------------------------------------------------------------------
Blade Component: <x-circuit-badge :state="..." />
- Props: state ('CLOSED' | 'HALF-OPEN' | 'OPEN')
- Warna tegas konsisten: CLOSED = emerald, HALF-OPEN = amber, OPEN = rose.
--}}
@props([
    'state' => 'CLOSED',
    'label' => null,
    'size' => 'sm',
])

@php
    $normalized = $state instanceof \BackedEnum ? (string) $state->value : strtoupper((string) $state);
    $normalized = str_replace('_', '-', $normalized);

    [$bg, $fg, $dot, $defaultLabel] = match ($normalized) {
        'OPEN' => ['var(--wg-open-bg)', 'var(--wg-open)', 'var(--wg-open)', 'OPEN'],
        'HALF-OPEN' => ['var(--wg-amber-bg)', 'var(--wg-amber)', 'var(--wg-amber)', 'HALF-OPEN'],
        default => ['var(--wg-closed-bg)', 'var(--wg-closed)', 'var(--wg-closed)', 'CLOSED'],
    };

    $padding = $size === 'md' ? 'px-2.5 py-1 text-xs' : 'px-2 py-0.5 text-[11px]';
@endphp

<span
    {{ $attributes->merge(['class' => "inline-flex items-center rounded font-semibold leading-none tracking-tight {$padding}"]) }}
    style="background-color: {{ $bg }}; color: {{ $fg }};"
>
    <span>{{ $label ?? $defaultLabel }}</span>
</span>
