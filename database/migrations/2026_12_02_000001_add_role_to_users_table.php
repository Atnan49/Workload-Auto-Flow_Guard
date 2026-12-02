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
         * Tambahkan kolom `role` ke tabel `users`:
         * - $table->string('role', 16)->default('member')->after('password');
         * Nilai: 'lead' | 'cs' | 'member' (DB-agnostic, hindari DB ENUM).
         */
    }

    public function down(): void
    {
        /*
         * INSTRUKSI FAQIH:
         * - Drop kolom `role` dari tabel `users`.
         */
    }
};
