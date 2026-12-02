<?php

/*
 * INSTRUKSI WIBI (Branch: feat/frontend-ui)
 * ---------------------------------------------------------------------------
 * Buat Livewire Full-Page Component: App\Livewire\ControlRoom
 * - Route: /control-room (halaman bintang utama, wire:poll.2s).
 * - Mount/render memanggil DigestReleaseService::releaseDueIfWorkHours($workspace).
 * - Tampilkan:
 *   1) Circuit Telemetry Grid (semua members lintas divisi: CLOSED/HALF-OPEN/OPEN, % beban, Focus/Cooldown)
 *   2) Live Decision Stream (probabilitas Jev, confidence, action, target & protected member)
 *   3) Chaos Simulator Bar (4 tombol preset ChaosSimulatorService + toggle simulated_clock: Realtime/10:30/22:30)
 *   4) Drawer Morning Digest & Escalated Lead (Release Digest Now, Force Assign, Self-Assign, Defer)
 *   5) Modal Manual Override (khusus Lead / Demo, panggil CircuitBreakerEngine::applyManualOverride)
 *   6) Tombol Reset Demo State (POST /demo/reset saat is_demo = true)
 */
