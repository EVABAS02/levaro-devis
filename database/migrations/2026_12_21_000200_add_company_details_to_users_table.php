<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Identité de l'émetteur affichée sur les devis et les factures. Tout est facultatif.
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('legal_form', 60)->nullable();
            $table->string('address')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('tax_id', 40)->nullable();
            $table->string('registration_number', 60)->nullable();
            $table->text('payment_details')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['legal_form', 'address', 'phone', 'tax_id', 'registration_number', 'payment_details']);
        });
    }
};
