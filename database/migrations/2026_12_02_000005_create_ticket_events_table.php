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
         * Buat tabel `ticket_events` (timeline status untuk /lapor & Protection Log):
         * - id()
         * - foreignId('ticket_id')->constrained()->cascadeOnDelete()
         * - string('actor_type', 24)             // reporter | cs | system | member | lead
         * - string('actor_name', 100)
         * - string('event_type', 32)             // created | cs_escalated | routed | throttled | started_focus | help_requested | resolved | overridden
         * - json('metadata')->nullable()
         * - timestamp('created_at')->useCurrent()
         * - index(['ticket_id', 'created_at'])
         */
    }

    public function down(): void
    {
        /*
         * INSTRUKSI FAQIH:
         * - Schema::dropIfExists('ticket_events');
         */
    }
};
