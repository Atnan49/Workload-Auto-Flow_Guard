<?php

/*
 * INSTRUKSI WIBI (Branch: feat/frontend-ui)
 * ---------------------------------------------------------------------------
 * Buat Livewire Full-Page Component: App\Livewire\CustomerPortal
 * - Route: /lapor/{slug?}
 * - Form publik kirim laporan: ticketType (bug/incident/revision/complaint/request),
 *   title, description, reporterName, reporterContact, parentTrackingCode (opsional revisi).
 * - Method submitReport(): validasi, buat Ticket (source CUSTOMER_PORTAL), langsung panggil
 *   CircuitBreakerEngine::routeTicket($ticket), tampilkan tracking_code WAF-XXXX.
 * - Live Status Tracker (wire:poll.2s) berdasarkan trackingCode input/hasil submit.
 */
