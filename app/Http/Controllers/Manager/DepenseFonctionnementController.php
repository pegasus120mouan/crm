<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\LocationVente\DepenseFonctionnement;
use App\Models\LocationVente\SalaireFonctionnement;
use App\Models\LocationVente\SalairePaiement;
use App\Models\Utilisateur;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DepenseFonctionnementController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('manager.fonctionnement.recurrentes');
    }

    public function recurrentes(): View
    {
        $debutMoisCourant = now()->startOfMonth()->toDateString();
        $salaires = SalaireFonctionnement::query()
            ->with(['paiements' => fn ($query) => $query->whereDate('mois', $debutMoisCourant)])
            ->orderByDesc('actif')
            ->orderBy('nom')
            ->get();

        $salairesMois = $salaires->filter(fn (SalaireFonctionnement $salaire) => $salaire->concerneMois());
        $totalRecurrent = (int) $salairesMois->sum('montant_mensuel');
        $totalPaye = (int) $salairesMois
            ->filter(fn (SalaireFonctionnement $salaire) => $salaire->estPayeCeMois())
            ->sum('montant_mensuel');

        $stats = [
            'recurrentes' => $totalRecurrent,
            'paye' => $totalPaye,
            'non_paye' => $totalRecurrent - $totalPaye,
        ];

        $managers = Utilisateur::query()
            ->whereIn('role', Utilisateur::ROLES_MANAGER)
            ->where('statut_compte', 1)
            ->orderBy('nom')
            ->orderBy('prenoms')
            ->get();
        $managersAvecSalaire = $salaires
            ->where('actif', true)
            ->pluck('utilisateur_id')
            ->filter()
            ->all();

        return view('manager.fonctionnement.recurrentes', compact(
            'stats',
            'salaires',
            'managers',
            'managersAvecSalaire',
        ));
    }

    public function autres(Request $request): View
    {
        $categorie = (string) $request->query('categorie', '');
        if (! array_key_exists($categorie, DepenseFonctionnement::CATEGORIES)) {
            $categorie = '';
        }

        $query = DepenseFonctionnement::query()
            ->where('categorie', '!=', DepenseFonctionnement::CATEGORIE_SALAIRE)
            ->orderByDesc('date_depense')
            ->orderByDesc('id');

        if ($categorie !== '') {
            $query->where('categorie', $categorie);
        }

        $depenses = $query->paginate(20)->withQueryString();

        $debutMois = now()->startOfMonth()->toDateString();
        $finMois = now()->endOfMonth()->toDateString();

        $stats = [
            'mois' => (int) DepenseFonctionnement::query()
                ->where('categorie', '!=', DepenseFonctionnement::CATEGORIE_SALAIRE)
                ->whereBetween('date_depense', [$debutMois, $finMois])
                ->sum('montant'),
            'local' => (int) DepenseFonctionnement::query()
                ->where('categorie', DepenseFonctionnement::CATEGORIE_LOCAL)
                ->whereBetween('date_depense', [$debutMois, $finMois])
                ->sum('montant'),
            'autres' => (int) DepenseFonctionnement::query()
                ->whereNotIn('categorie', [
                    DepenseFonctionnement::CATEGORIE_SALAIRE,
                    DepenseFonctionnement::CATEGORIE_LOCAL,
                ])
                ->whereBetween('date_depense', [$debutMois, $finMois])
                ->sum('montant'),
        ];

        $categories = DepenseFonctionnement::CATEGORIES;

        return view('manager.fonctionnement.autres', compact(
            'depenses',
            'stats',
            'categories',
            'categorie',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->depenseValidee($request);

        DepenseFonctionnement::query()->create($data);

        return redirect()
            ->route('manager.fonctionnement.autres')
            ->with('success', 'Dépense de fonctionnement enregistrée.');
    }

    public function destroy(DepenseFonctionnement $depenseFonctionnement): RedirectResponse
    {
        $depenseFonctionnement->delete();

        return back()->with('success', 'Dépense de fonctionnement annulée.');
    }

    public function storeSalaire(Request $request): RedirectResponse
    {
        SalaireFonctionnement::query()->create($this->salaireValide($request));

        return redirect()
            ->route('manager.fonctionnement.recurrentes')
            ->with('success', 'Salaire enregistré. Il sera compté chaque mois.');
    }

    public function updateSalaire(Request $request, SalaireFonctionnement $salaireFonctionnement): RedirectResponse
    {
        $salaireFonctionnement->update($this->salaireValide($request, $salaireFonctionnement));

        return redirect()
            ->route('manager.fonctionnement.recurrentes')
            ->with('success', 'Salaire modifié.');
    }

    public function arreterSalaire(SalaireFonctionnement $salaireFonctionnement): RedirectResponse
    {
        $salaireFonctionnement->arreter();

        return redirect()
            ->route('manager.fonctionnement.recurrentes')
            ->with('success', 'Salaire arrêté. Il n’est plus compté à partir du mois prochain.');
    }

    public function paiementSalaire(Request $request, SalaireFonctionnement $salaireFonctionnement): RedirectResponse
    {
        $data = $request->validate([
            'paye' => ['required', 'boolean'],
        ]);

        if (! $salaireFonctionnement->concerneMois(now())) {
            throw ValidationException::withMessages([
                'paye' => 'Ce salaire ne concerne pas le mois en cours.',
            ]);
        }

        $paye = (bool) $data['paye'];

        SalairePaiement::query()->updateOrCreate(
            [
                'salaire_id' => $salaireFonctionnement->id,
                'mois' => now()->startOfMonth()->toDateString(),
            ],
            [
                'paye' => $paye,
                'date_paiement' => $paye ? now()->toDateString() : null,
            ]
        );

        return redirect()
            ->route('manager.fonctionnement.recurrentes')
            ->with('success', $paye ? 'Salaire marqué comme payé.' : 'Salaire marqué comme non payé.');
    }

    public function destroySalaire(SalaireFonctionnement $salaireFonctionnement): RedirectResponse
    {
        $salaireFonctionnement->delete();

        return redirect()
            ->route('manager.fonctionnement.recurrentes')
            ->with('success', 'Salaire supprimé.');
    }

    /**
     * @return array{categorie: string, date_depense: string, montant: int, libelle: string, notes: string|null}
     */
    private function depenseValidee(Request $request): array
    {
        $montant = preg_replace('/\D+/', '', (string) $request->input('montant', ''));
        $request->merge([
            'montant' => $montant === '' ? null : (int) $montant,
        ]);

        return $request->validate([
            'categorie' => ['required', 'string', Rule::in(array_keys(DepenseFonctionnement::CATEGORIES))],
            'date_depense' => ['required', 'date'],
            'montant' => ['required', 'integer', 'min:1'],
            'libelle' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'categorie.in' => 'Les salaires se définissent dans les dépenses récurrentes, pas comme une dépense ponctuelle.',
        ]);
    }

    /**
     * @return array{utilisateur_id: int, nom: string, fonction: string, montant_mensuel: int, date_debut: string, date_fin: string|null, notes: string|null, actif: bool}
     */
    private function salaireValide(Request $request, ?SalaireFonctionnement $salaire = null): array
    {
        $montant = preg_replace('/\D+/', '', (string) $request->input('montant_mensuel', ''));
        $request->merge([
            'montant_mensuel' => $montant === '' ? null : (int) $montant,
        ]);

        $data = $request->validate([
            'utilisateur_id' => [
                'required',
                'integer',
                Rule::exists('utilisateurs', 'id')->where(function ($query) {
                    $query->whereIn('role', Utilisateur::ROLES_MANAGER)
                        ->where('statut_compte', 1);
                }),
            ],
            'montant_mensuel' => ['required', 'integer', 'min:1'],
            'date_debut' => ['required', 'date'],
            'date_fin' => ['nullable', 'date', 'after_or_equal:date_debut'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'utilisateur_id.required' => 'Sélectionnez un manager ou un manager admin.',
            'utilisateur_id.exists' => 'Sélectionnez un manager ou un manager admin actif.',
            'montant_mensuel.required' => 'Indiquez le salaire mensuel.',
            'date_debut.required' => 'Indiquez le mois de début.',
            'date_fin.after_or_equal' => 'La date de fin doit être après la date de début.',
        ]);

        $dejaPris = SalaireFonctionnement::query()
            ->where('utilisateur_id', $data['utilisateur_id'])
            ->where('actif', true)
            ->when($salaire, fn ($query) => $query->whereKeyNot($salaire->id))
            ->exists();

        if ($dejaPris) {
            throw ValidationException::withMessages([
                'utilisateur_id' => 'Cette personne a déjà un salaire actif.',
            ]);
        }

        $manager = Utilisateur::query()->findOrFail($data['utilisateur_id']);
        $data['nom'] = $manager->nomComplet();
        $data['fonction'] = $manager->libelleRoleManager();
        $data['actif'] = empty($data['date_fin']);

        return $data;
    }
}
