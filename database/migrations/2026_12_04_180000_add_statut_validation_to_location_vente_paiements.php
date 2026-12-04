<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('location_vente_paiements', function (Blueprint $table) {
            if (! Schema::hasColumn('location_vente_paiements', 'statut_validation')) {
                $table->string('statut_validation', 30)
                    ->default('confirme')
                    ->after('enregistre_par')
                    ->index();
            }
        });

        DB::table('location_vente_paiements')
            ->whereNull('statut_validation')
            ->orWhere('statut_validation', '')
            ->update(['statut_validation' => 'confirme']);
    }

    public function down(): void
    {
        Schema::table('location_vente_paiements', function (Blueprint $table) {
            if (Schema::hasColumn('location_vente_paiements', 'statut_validation')) {
                $table->dropColumn('statut_validation');
            }
        });
    }
};
