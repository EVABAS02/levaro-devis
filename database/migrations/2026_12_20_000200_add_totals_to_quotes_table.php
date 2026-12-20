<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Colonnes nulles pour les devis existants : sans lignes, un devis reste un montant simple.
    public function up(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->string('discount_type', 10)->nullable()->after('amount');
            $table->decimal('discount_value', 12, 2)->nullable()->after('discount_type');
            $table->decimal('tax_rate', 5, 2)->nullable()->after('discount_value');
            $table->decimal('subtotal', 12, 2)->nullable()->after('tax_rate');
            $table->decimal('discount_amount', 12, 2)->nullable()->after('subtotal');
            $table->decimal('tax_amount', 12, 2)->nullable()->after('discount_amount');
        });
    }

    public function down(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->dropColumn(['discount_type', 'discount_value', 'tax_rate', 'subtotal', 'discount_amount', 'tax_amount']);
        });
    }
};
