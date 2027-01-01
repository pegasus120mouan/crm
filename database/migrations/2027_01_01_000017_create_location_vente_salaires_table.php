<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('location_vente_salaires', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->string('fonction', 120)->nullable();
            $table->unsignedInteger('montant_mensuel');
            $table->date('date_debut');
            $table->date('date_fin')->nullable();
            $table->string('notes', 1000)->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();

            $table->index(['date_debut', 'date_fin'], 'lv_salaires_periode_idx');
        });

        $salaires = DB::table('location_vente_depenses_fonctionnement')
            ->where('categorie', 'salaire')
            ->orderBy('id')
            ->get();

        foreach ($salaires as $salaire) {
            DB::table('location_vente_salaires')->insert([
                'nom' => $salaire->libelle,
                'fonction' => null,
                'montant_mensuel' => $salaire->montant,
                'date_debut' => $salaire->date_depense,
                'date_fin' => null,
                'notes' => $salaire->notes,
                'actif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('location_vente_depenses_fonctionnement')
            ->where('categorie', 'salaire')
            ->delete();
    }

    public function down(): void
    {
        Schema::dropIfExists('location_vente_salaires');
    }
};
