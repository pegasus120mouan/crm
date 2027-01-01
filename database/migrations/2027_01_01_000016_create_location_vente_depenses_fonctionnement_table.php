<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('location_vente_depenses_fonctionnement', function (Blueprint $table) {
            $table->id();
            $table->string('categorie', 40);
            $table->date('date_depense');
            $table->unsignedInteger('montant');
            $table->string('libelle');
            $table->string('notes', 1000)->nullable();
            $table->timestamps();

            $table->index(['categorie', 'date_depense'], 'lv_fonct_cat_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('location_vente_depenses_fonctionnement');
    }
};
