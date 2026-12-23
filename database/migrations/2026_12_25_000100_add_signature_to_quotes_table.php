<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            // Dessin PNG du client (data URL), enregistré quand il accepte le devis.
            $table->text('accepted_signature')->nullable()->after('accepted_by_name');
        });
    }

    public function down(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->dropColumn('accepted_signature');
        });
    }
};
