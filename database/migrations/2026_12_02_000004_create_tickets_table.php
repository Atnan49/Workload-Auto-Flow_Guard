<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
         * INSTRUKSI FAQIH (Branch: feat/database-schema)
         * -------------------------------------------------------------------
         * Buat tabel `tickets` (bug, insiden, revisi, komplain, permintaan):
         * - id()
         * - foreignId('workspace_id')->constrained()->cascadeOnDelete()
         * - string('tracking_code', 24)->unique()
         * - string('source', 24)                 // customer_portal | cs_desk | webhook | simulator
         * - string('ticket_type', 24)            // bug | incident | revision | complaint | request
         * - string('title', 180)
         * - text('description')
         * - string('reporter_name', 100)->nullable()
         * - string('reporter_contact', 100)->nullable()
         * - text('cs_notes')->nullable()
         * - foreignId('parent_ticket_id')->nullable()->constrained('tickets')->nullOnDelete()
         * - string('status', 24)                 // lihat App\Enums\TicketStatus
         * - foreignId('assigned_member_id')->nullable()->constrained('members')->nullOnDelete()
         * - unsignedTinyInteger('cognitive_weight')->default(2)
         * - timestamp('scheduled_release_at')->nullable()
         * - text('resolution_note')->nullable()
         * - timestamp('started_at')->nullable()
         * - timestamp('resolved_at')->nullable()
         * - timestamps()
         * - index(['workspace_id', 'status'])
         * - index(['assigned_member_id', 'status'])
         */
    }

    public function down(): void
    {
        /*
         * INSTRUKSI FAQIH:
         * - Schema::dropIfExists('tickets');
         */
    }
};
