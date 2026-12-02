<?php

/*
 * INSTRUKSI FAQIH (Branch: feat/database-schema)
 * ---------------------------------------------------------------------------
 * Buat PHP 8.4 backed string enum: App\Enums\TicketStatus
 * Seluruh status lifecycle tiket:
 * - INTAKE         = 'intake'
 * - CS_TRIAGE      = 'cs_triage'
 * - QUEUED_DIGEST  = 'queued_digest'
 * - QUEUED_BREAK   = 'queued_break'
 * - PARKED_CIRCUIT = 'parked_circuit'
 * - ESCALATED_LEAD = 'escalated_lead'
 * - ASSIGNED       = 'assigned'
 * - IN_PROGRESS    = 'in_progress'
 * - RESOLVED       = 'resolved'
 * - CS_RESOLVED    = 'cs_resolved'
 * Tambahkan helper method labelPelapor(): string untuk status ramah pelanggan di /lapor.
 */
