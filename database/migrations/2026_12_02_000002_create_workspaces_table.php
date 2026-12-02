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
         * Buat tabel `workspaces` (konfigurasi perusahaan & demo sandbox):
         * - id()
         * - foreignId('owner_user_id')->nullable()->constrained('users')->nullOnDelete()
         * - string('name', 120)
         * - string('slug', 64)->unique()
         * - boolean('is_demo')->default(false)
         * - boolean('demo_template')->default(false)
         * - string('work_start', 5)->default('09:00')
         * - string('work_end', 5)->default('18:00')
         * - string('timezone', 40)->default('Asia/Jakarta')
         * - string('simulated_clock', 5)->nullable()  // contoh: '10:30', '22:30', null = real clock
         * - unsignedTinyInteger('amber_threshold')->default(65)
         * - unsignedTinyInteger('red_threshold')->default(85)
         * - unsignedSmallInteger('cooldown_minutes')->default(30)
         * - string('webhook_secret', 64)
         * - timestamps()
         * - index(['is_demo', 'demo_template', 'created_at'])
         */
    }

    public function down(): void
    {
        /*
         * INSTRUKSI FAQIH:
         * - Schema::dropIfExists('workspaces');
         */
    }
};
