<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // direct : la facture ne vient pas d'un devis envoyé au client, la page n'affiche ni référence de devis ni « bon pour accord ».
    // deposit_received : acompte déjà encaissé, déduit du solde dû affiché sur la facture.
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->boolean('direct')->default(false)->after('status');
            $table->decimal('deposit_received', 12, 2)->nullable()->after('amount');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['direct', 'deposit_received']);
        });
    }
};
