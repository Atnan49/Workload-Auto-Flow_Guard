@props([
    'compact' => false,
    'class' => '',
])

<div
    wire:ignore
    data-jev-buddy-3d
    data-jev-compact="{{ $compact ? '1' : '0' }}"
    title="Klik Jev untuk menyapa!"
    {{ $attributes->merge([
        'class' => ($compact
            ? 'relative aspect-square w-14 sm:w-16 shrink-0 '
            : 'relative aspect-[480/420] w-full max-w-[320px] sm:max-w-[420px] lg:max-w-[480px] ') . $class,
    ]) }}
>
    <img
        data-jev-fallback
        src="{{ asset('images/jev-buddy.svg') }}"
        alt="Ilustrasi Jev AI Guardian"
        class="h-full w-full object-contain select-none"
        width="{{ $compact ? 64 : 480 }}"
        height="{{ $compact ? 64 : 420 }}"
    >
</div>
