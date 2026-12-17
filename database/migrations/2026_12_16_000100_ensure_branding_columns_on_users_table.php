<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Les colonnes de personnalisation (nom de l'entreprise, logo) étaient ajoutées
// dans la migration de création de la table users, déjà exécutée en production.
// Cette migration les ajoute seulement si elles manquent, donc elle est sans risque
// sur une base existante comme sur une base neuve.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'company_name')) {
                $table->string('company_name')->nullable();
            }
            if (!Schema::hasColumn('users', 'logo_url')) {
                $table->string('logo_url')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (['company_name', 'logo_url'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
