@extends('layout.app')

@section('title', 'Reçu de paiement – Location-vente')

@section('content')
  @php($fcfa = fn ($montant) => number_format((int) $montant, 0, ',', ' ').' FCFA')

  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
      <h4 class="mb-1">Reçu de paiement</h4>
      <p class="text-muted mb-0">Choisissez un versement pour afficher et imprimer son reçu.</p>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <form method="GET" action="{{ route('manager.recus.index') }}" class="row g-2 align-items-end">
        <div class="col-md-2">
          <label class="form-label">Du</label>
          <input type="date" name="du" class="form-control" value="{{ $filtres['du'] ?? '' }}">
        </div>
        <div class="col-md-2">
          <label class="form-label">Au</label>
          <input type="date" name="au" class="form-control" value="{{ $filtres['au'] ?? '' }}">
        </div>
        <div class="col-md-4">
          <label class="form-label">Livreur</label>
          <select name="livreur_id" class="form-select">
            <option value="">Tous les livreurs</option>
            @foreach ($livreurs as $livreur)
              <option value="{{ $livreur->id }}" @selected(($filtres['livreur_id'] ?? null) == $livreur->id)>{{ $livreur->nomComplet() }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-4 d-flex gap-2">
          <button type="submit" class="btn btn-outline-primary">Filtrer</button>
          <a href="{{ route('manager.recus.index') }}" class="btn btn-outline-secondary">Réinitialiser</a>
        </div>
      </form>
    </div>
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead>
          <tr>
            <th>N° reçu</th>
            <th>Date</th>
            <th>Livreur</th>
            <th>Contrat</th>
            <th>Mode</th>
            <th class="text-end">Montant</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($paiements as $paiement)
            <tr>
              <td class="fw-medium">{{ $paiement->numeroRecu() }}</td>
              <td>{{ $paiement->date_paiement->format('d/m/Y') }}</td>
              <td>{{ $paiement->contrat?->livreur?->nomComplet() }}</td>
              <td>
                <a href="{{ route('manager.contrats.show', $paiement->contrat_id) }}">{{ $paiement->contrat?->reference }}</a>
                <br><small class="text-muted">{{ $paiement->contrat?->moto?->immatriculationAffichee() }}</small>
              </td>
              <td>{{ $paiement->mode }}</td>
              <td class="text-end fw-medium">{{ $fcfa($paiement->montant) }}</td>
              <td class="text-end">
                <a href="{{ route('manager.recus.show', $paiement) }}" class="btn btn-sm btn-primary">Voir le reçu</a>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="text-center py-4">Aucun paiement à imprimer</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="card-footer d-flex justify-content-end">
      {{ $paiements->links() }}
    </div>
  </div>
@endsection
