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
         * Buat tabel `members` (karyawan lintas IT, CS, Operations, Finance, Creative):
         * - id()
         * - foreignId('workspace_id')->constrained()->cascadeOnDelete()
         * - foreignId('user_id')->nullable()->constrained()->nullOnDelete()
         * - string('name', 100)
         * - string('role_title', 80)
         * - string('department', 24)             // IT | CS | Operations | Finance | Creative
         * - json('skills')                       // array tag skill huruf kecil
         * - boolean('is_standby')->default(false)
         * - string('shift_start', 5)->nullable()
         * - string('shift_end', 5)->nullable()
         * - unsignedTinyInteger('active_load_pct')->default(0)
         * - string('circuit_state', 16)->default('CLOSED')  // CLOSED | HALF-OPEN | OPEN
         * - timestamp('deep_focus_until')->nullable()
         * - timestamp('cooldown_until')->nullable()
         * - timestamp('circuit_tripped_until')->nullable()
         * - unsignedTinyInteger('late_night_count_48h')->default(0)
         * - unsignedInteger('protected_count')->default(0)
         * - timestamps()
         * - index(['workspace_id', 'circuit_state'])
         * - index(['workspace_id', 'department'])
         */
    }

    public function down(): void
    {
        /*
         * INSTRUKSI FAQIH:
         * - Schema::dropIfExists('members');
         */
    }
};
