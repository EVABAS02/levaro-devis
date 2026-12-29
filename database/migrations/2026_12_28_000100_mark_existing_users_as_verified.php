<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * La confirmation de l'adresse devient obligatoire : les comptes déjà créés restent utilisables.
     */
    public function up(): void
    {
        DB::table('users')->whereNull('email_verified_at')->update(['email_verified_at' => now()]);
    }

    public function down(): void
    {
        // Rien à défaire : on ne sait plus quels comptes n'étaient pas confirmés.
    }
};
