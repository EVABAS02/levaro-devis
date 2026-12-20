<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Tout est facultatif : un devis existant reste valide sans ces conditions.
    public function up(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->unsignedSmallInteger('valid_days')->nullable()->after('currency');
            $table->string('delivery_delay')->nullable()->after('valid_days');
            $table->decimal('deposit_percent', 5, 2)->nullable()->after('delivery_delay');
            $table->text('payment_terms')->nullable()->after('deposit_percent');
            $table->text('terms')->nullable()->after('payment_terms');
            $table->string('accepted_by_name', 120)->nullable()->after('responded_at');
        });
    }

    public function down(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->dropColumn(['valid_days', 'delivery_delay', 'deposit_percent', 'payment_terms', 'terms', 'accepted_by_name']);
        });
    }
};
