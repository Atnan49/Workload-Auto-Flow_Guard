<?php

/*
 * INSTRUKSI FAQIH (Branch: feat/database-schema)
 * ---------------------------------------------------------------------------
 * Buat Eloquent Model: App\Models\TicketEvent
 * - Set public $timestamps = false; (tabel hanya punya created_at).
 * - Gunakan #[Fillable([...])] untuk ticket_id, actor_type, actor_name, event_type, metadata, created_at.
 * - Casts: metadata => array, created_at => datetime.
 * - Relasi: ticket(): BelongsTo(Ticket).
 */
