<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Une facture directe peut être faite pour un client qui n'a ni téléphone ni e-mail.
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
        });
    }

    public function down(): void
    {
        // On ne peut pas remettre NOT NULL tant que des clients sans e-mail existent.
        DB::table('clients')->whereNull('email')->update(['email' => '']);

        Schema::table('clients', function (Blueprint $table) {
            $table->string('email')->nullable(false)->change();
        });
    }
};
