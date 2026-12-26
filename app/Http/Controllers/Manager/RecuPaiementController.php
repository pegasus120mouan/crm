<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\LocationVente\Livreur;
use App\Models\LocationVente\Paiement;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RecuPaiementController extends Controller
{
    public function index(Request $request): View
    {
        $filtres = $request->validate([
            'du' => ['nullable', 'date'],
            'au' => ['nullable', 'date'],
            'livreur_id' => ['nullable', 'integer'],
        ]);

        $paiements = Paiement::query()
            ->when($filtres['du'] ?? null, fn ($query, $du) => $query->whereDate('date_paiement', '>=', $du))
            ->when($filtres['au'] ?? null, fn ($query, $au) => $query->whereDate('date_paiement', '<=', $au))
            ->when($filtres['livreur_id'] ?? null, fn ($query, $livreurId) => $query->whereHas('contrat', fn ($query) => $query->where('livreur_id', $livreurId)))
            ->with(['contrat.livreur', 'contrat.moto'])
            ->orderByDesc('date_paiement')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $livreurs = Livreur::query()->has('contrats')->orderBy('nom')->orderBy('prenoms')->get();

        return view('manager.recus.index', compact('paiements', 'livreurs', 'filtres'));
    }

    public function show(Paiement $paiement): View
    {
        $paiement->load(['contrat.livreur', 'contrat.moto', 'auteur']);
        $contrat = $paiement->contrat;

        $payeApres = (int) $contrat->paiements()
            ->where(function ($query) use ($paiement) {
                $query->whereDate('date_paiement', '<', $paiement->date_paiement)
                    ->orWhere(function ($query) use ($paiement) {
                        $query->whereDate('date_paiement', $paiement->date_paiement)
                            ->where('id', '<=', $paiement->id);
                    });
            })
            ->sum('montant');

        $nombre = $contrat->nombreEcheances();
        $effectues = 0;
        if ($nombre > 0 && $payeApres >= (int) $contrat->prix_total) {
            $effectues = $nombre;
        } elseif ($nombre > 0 && (int) $contrat->montant_echeance > 0) {
            $couvert = $payeApres - (int) $contrat->apport;
            $effectues = (int) min($nombre, max(0, intdiv($couvert, (int) $contrat->montant_echeance)));
        }

        return view('manager.recus.show', [
            'paiement' => $paiement,
            'contrat' => $contrat,
            'nombreAEffectuer' => $nombre,
            'nombreEffectue' => $effectues,
            'resteAEffectuer' => max(0, $nombre - $effectues),
        ]);
    }
}
