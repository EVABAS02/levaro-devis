<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->json('payment_methods')->nullable()->after('payment_terms');
            $table->string('chosen_payment_method', 60)->nullable()->after('payment_methods');
        });
    }

    public function down(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->dropColumn(['payment_methods', 'chosen_payment_method']);
        });
    }
};
