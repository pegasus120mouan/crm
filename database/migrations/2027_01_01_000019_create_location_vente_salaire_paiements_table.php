<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('location_vente_salaire_paiements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salaire_id')
                ->constrained('location_vente_salaires')
                ->cascadeOnDelete();
            $table->date('mois');
            $table->boolean('paye')->default(false);
            $table->date('date_paiement')->nullable();
            $table->timestamps();

            $table->unique(['salaire_id', 'mois'], 'lv_salaire_paiement_mois_uidx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('location_vente_salaire_paiements');
    }
};
