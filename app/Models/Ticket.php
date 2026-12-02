<?php

/*
 * INSTRUKSI FAQIH (Branch: feat/database-schema)
 * ---------------------------------------------------------------------------
 * Buat Eloquent Model: App\Models\Ticket
 * - Gunakan #[Fillable([...])] untuk semua kolom tickets.
 * - Casts: source => TicketSource::class, ticket_type => TicketType::class,
 *          status => TicketStatus::class, cognitive_weight => integer,
 *          scheduled_release_at => datetime, started_at => datetime, resolved_at => datetime.
 * - Relasi: workspace(): BelongsTo, assignedMember(): BelongsTo(Member),
 *           parentTicket(): BelongsTo(Ticket, 'parent_ticket_id'),
 *           childRevisions(): HasMany(Ticket, 'parent_ticket_id'),
 *           events(): HasMany(TicketEvent), decisionLogs(): HasMany(DecisionLog).
 * - Tambahkan helper static generateTrackingCode(): string (format WAF-XXXX unik).
 */
