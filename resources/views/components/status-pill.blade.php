{{--
INSTRUKSI WIBI (Branch: feat/frontend-ui)
---------------------------------------------------------------------------
Blade Component: <x-status-pill :status="..." />
- Badge status tiket atau decision action (ALLOW, THROTTLE, REROUTE, TRIP_CIRCUIT, ESCALATE_LEAD).
--}}
@props([
    'status' => '',
    'label' => null,
])

@php
    $raw = $status instanceof \BackedEnum ? (string) $status->value : (string) $status;
    $key = strtoupper($raw);

    [$bg, $fg, $text] = match ($key) {
        'ALLOW', 'ROUTE' => ['var(--wg-brand-soft)', 'var(--wg-brand-soft-text)', 'ALLOW'],
        'THROTTLE', 'QUEUED_DIGEST', 'QUEUED_BREAK' => ['var(--wg-amber-bg)', 'var(--wg-amber)', match ($key) {
            'QUEUED_DIGEST' => 'DIGEST 09:00',
            'QUEUED_BREAK' => 'ANTREAN JEDA',
            default => 'THROTTLE',
        }],
        'REROUTE' => ['var(--wg-closed-bg)', 'var(--wg-closed)', 'REROUTE'],
        'TRIP_CIRCUIT', 'PARKED_CIRCUIT', 'INCIDENT' => ['var(--wg-open-bg)', 'var(--wg-open)', match ($key) {
            'PARKED_CIRCUIT' => 'PARKIR SIRKUIT',
            'INCIDENT' => 'INCIDENT',
            default => 'TRIP_CIRCUIT',
        }],
        'ESCALATE_LEAD', 'ESCALATED_LEAD' => ['var(--wg-open-bg)', 'var(--wg-open)', $key === 'ESCALATED_LEAD' ? 'ESKALASI LEAD' : 'ESCALATE_LEAD'],
        'RESOLVED', 'CS_RESOLVED' => ['var(--wg-closed-bg)', 'var(--wg-closed)', $key === 'CS_RESOLVED' ? 'SELESAI CS' : 'SELESAI'],
        'IN_PROGRESS' => ['var(--wg-brand-soft)', 'var(--wg-brand-soft-text)', 'DIKERJAKAN'],
        'ASSIGNED' => ['var(--wg-brand-soft)', 'var(--wg-brand-soft-text)', 'DITUGASKAN'],
        'CS_TRIAGE' => ['var(--wg-amber-bg)', 'var(--wg-amber)', 'TRIAGE CS'],
        'INTAKE' => ['var(--wg-subtle)', 'var(--wg-text-secondary)', 'DITERIMA'],
        'BUG', 'REVISION', 'COMPLAINT', 'REQUEST' => ['var(--wg-subtle)', 'var(--wg-text-secondary)', $key],
        default => ['var(--wg-subtle)', 'var(--wg-text-secondary)', $raw !== '' ? $raw : '—'],
    };
@endphp

<span
    {{ $attributes->merge(['class' => 'inline-flex items-center rounded px-2 py-0.5 text-[11px] font-semibold leading-none tracking-tight whitespace-nowrap']) }}
    style="background-color: {{ $bg }}; color: {{ $fg }};"
>
    {{ $label ?? $text }}
</span>
