<?php

namespace Tests\Feature;

use App\Models\LocationVente\Contrat;
use App\Models\LocationVente\Livreur;
use App\Models\LocationVente\Moto;
use App\Models\LocationVente\Paiement;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RecuPaiementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-10-03 10:00:00');

        Schema::dropIfExists('utilisateurs');
        Schema::create('utilisateurs', function (Blueprint $table) {
            $table->id();
            $table->string('nom')->nullable();
            $table->string('prenoms')->nullable();
            $table->string('login')->nullable();
            $table->string('avatar')->nullable();
            $table->string('role')->nullable();
            $table->boolean('statut_compte')->default(true);
        });

        $this->artisan('migrate', ['--path' => [
            'database/migrations/2026_10_03_000001_create_location_vente_tables.php',
            'database/migrations/2026_10_03_000002_add_kyc_to_location_vente_livreurs.php',
            'database/migrations/2026_10_03_000003_set_livreur_statut_default_inactif.php',
            'database/migrations/2026_10_03_000004_make_moto_immatriculation_nullable.php',
            'database/migrations/2026_10_03_000005_add_price_breakdown_to_location_vente_contrats.php',
            'database/migrations/2026_10_15_000006_add_photo_carburant_cylindree_to_location_vente_motos.php',
            'database/migrations/2026_10_15_000007_add_duree_and_date_fin_to_location_vente_contrats.php',
            'database/migrations/2026_11_13_192510_add_credentials_to_location_vente_livreurs.php',
            'database/migrations/2026_11_14_133750_create_location_vente_moto_documents_table.php',
            'database/migrations/2026_11_18_000008_create_location_vente_immobilisations_table.php',
            'database/migrations/2026_11_18_000009_create_location_vente_depenses_table.php',
            'database/migrations/2026_11_21_000010_create_location_vente_gerants_table.php',
            'database/migrations/2026_11_21_000011_add_photo_to_location_vente_gerants_table.php',
            'database/migrations/2026_11_21_000012_create_location_vente_types_moto_table.php',
            'database/migrations/2026_11_21_000013_add_marge_to_location_vente_types_moto_table.php',
            'database/migrations/2026_11_21_000014_add_cout_acquisition_to_location_vente_types_moto_table.php',
            'database/migrations/2026_11_21_000015_add_montant_journalier_to_location_vente_types_moto_table.php',
            'database/migrations/2026_12_04_180000_add_statut_validation_to_location_vente_paiements.php',
        ]]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_manager_can_open_a_payment_receipt_from_the_menu(): void
    {
        $contrat = $this->contrat();
        $paiement = $contrat->paiements()->create([
            'montant' => 20000,
            'date_paiement' => '2026-10-03',
            'type' => Paiement::TYPE_ECHEANCE,
            'mode' => 'Orange Money',
            'reference' => 'OM-100',
        ]);
        $contrat->paiements()->create([
            'montant' => 10000,
            'date_paiement' => '2026-10-04',
            'type' => Paiement::TYPE_ECHEANCE,
            'mode' => 'Espèces',
        ]);

        $this->asManager()->get(route('manager.paiements.index'))
            ->assertOk()
            ->assertSee('Reçu de paiement')
            ->assertSee(route('manager.recus.show', $paiement), false);

        $this->asManager()->get(route('manager.recus.index'))
            ->assertOk()
            ->assertSee('Reçu de paiement')
            ->assertSee($paiement->numeroRecu())
            ->assertSee('Ibrahim Kone')
            ->assertSee('20 000 FCFA')
            ->assertSee('Voir le reçu');

        $this->asManager()->get(route('manager.recus.show', $paiement))
            ->assertOk()
            ->assertSee($paiement->numeroRecu())
            ->assertSee('Ibrahim Kone')
            ->assertSee('0701020304')
            ->assertSee($contrat->reference)
            ->assertSee('Haojue HJ125')
            ->assertSee('HA9XCAPX3TOMBYI02')
            ->assertDontSee('Immat. en cours')
            ->assertSee('20 000 FCFA')
            ->assertSee('Orange Money')
            ->assertSee('OM-100')
            ->assertSee('Nombre de paiement à effectuer')
            ->assertSee('Nombre de paiement effectué')
            ->assertSee('Reste à effectuer')
            ->assertSeeInOrder(['Nombre de paiement à effectuer', '10', 'Nombre de paiement effectué', '2', 'Reste à effectuer', '8'])
            ->assertDontSee('Total du contrat')
            ->assertSee('Imprimer');
    }

    public function test_commercial_cannot_open_payment_receipts(): void
    {
        $this->withSession(['utilisateur' => ['id' => 2, 'login' => 'pauline', 'role' => 'commercial']])
            ->get(route('manager.recus.index'))
            ->assertRedirect(route('dashboard'));
    }

    private function asManager(): static
    {
        return $this->withSession(['utilisateur' => ['id' => 1, 'nom' => 'Kouassi', 'prenoms' => 'Marc', 'login' => 'marc', 'role' => 'manager']]);
    }

    private function contrat(): Contrat
    {
        $livreur = Livreur::create(['nom' => 'Kone', 'prenoms' => 'Ibrahim', 'contact' => '0701020304', 'statut' => true]);
        $moto = Moto::create([
            'marque' => 'Haojue',
            'modele' => 'HJ125',
            'numero_chassis' => 'HA9XCAPX3TOMBYI02',
            'statut' => Moto::STATUT_EN_LOCATION,
        ]);

        $contrat = Contrat::create([
            'livreur_id' => $livreur->id,
            'moto_id' => $moto->id,
            'prix_total' => 100000,
            'apport' => 0,
            'montant_echeance' => 10000,
            'frequence' => 'hebdomadaire',
            'date_debut' => '2026-10-01',
            'statut' => Contrat::STATUT_EN_COURS,
        ]);
        $contrat->attribuerReference();

        return $contrat;
    }
}
