@extends('layout.app')

@section('title', 'Reçu '.$paiement->numeroRecu())

@section('content')
  @php($fcfa = fn ($montant) => number_format((int) $montant, 0, ',', ' ').' FCFA')
  @php($auteur = trim(($paiement->auteur?->prenoms ?? '').' '.($paiement->auteur?->nom ?? '')))

  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2 recu-actions">
    <a href="{{ route('manager.recus.index') }}" class="btn btn-outline-secondary">Retour aux reçus</a>
    <button type="button" class="btn btn-primary" onclick="window.print()">
      <i class="icon-base bx bx-printer me-1"></i> Imprimer
    </button>
  </div>

  <div class="card recu-paiement mx-auto" style="max-width: 720px;">
    <div class="card-body p-4 p-md-5">
      <div class="d-flex justify-content-between align-items-start mb-4">
        <div>
          <img src="{{ asset('img/logo/logo.png') }}" alt="OVL CRM" style="height: 42px; width: auto;">
          <div class="text-muted small mt-2">Location-vente de motos</div>
        </div>
        <div class="text-end">
          <h4 class="mb-1">Reçu de paiement</h4>
          <div class="fw-medium">{{ $paiement->numeroRecu() }}</div>
          <div class="text-muted">{{ $paiement->date_paiement->format('d/m/Y') }}</div>
        </div>
      </div>

      <dl class="row mb-4">
        <dt class="col-sm-5 text-muted fw-normal">Reçu de</dt>
        <dd class="col-sm-7">{{ $contrat->livreur?->nomComplet() }}</dd>
        <dt class="col-sm-5 text-muted fw-normal">Contact</dt>
        <dd class="col-sm-7">{{ $contrat->livreur?->contact ?: '—' }}</dd>
        <dt class="col-sm-5 text-muted fw-normal">Contrat</dt>
        <dd class="col-sm-7">{{ $contrat->reference }}</dd>
        <dt class="col-sm-5 text-muted fw-normal">Moto</dt>
        <dd class="col-sm-7">{{ trim(($contrat->moto?->marque ?? '').' '.($contrat->moto?->modele ?? '')) }}</dd>
        <dt class="col-sm-5 text-muted fw-normal">Châssis</dt>
        <dd class="col-sm-7">{{ $contrat->moto?->numero_chassis ?: '—' }}</dd>
        <dt class="col-sm-5 text-muted fw-normal">Type</dt>
        <dd class="col-sm-7">{{ $paiement->type === 'apport' ? 'Apport initial' : 'Échéance' }}</dd>
        <dt class="col-sm-5 text-muted fw-normal">Mode</dt>
        <dd class="col-sm-7">{{ $paiement->mode }}</dd>
        <dt class="col-sm-5 text-muted fw-normal">Référence</dt>
        <dd class="col-sm-7">{{ $paiement->reference ?: '—' }}</dd>
      </dl>

      <div class="border rounded p-3 mb-4">
        <div class="d-flex justify-content-between mb-2">
          <span>Montant reçu</span>
          <strong>{{ $fcfa($paiement->montant) }}</strong>
        </div>
        <div class="d-flex justify-content-between mb-2">
          <span>Nombre de paiement à effectuer</span>
          <span>{{ $nombreAEffectuer }}</span>
        </div>
        <div class="d-flex justify-content-between mb-2">
          <span>Nombre de paiement effectué</span>
          <span>{{ $nombreEffectue }}</span>
        </div>
        <div class="d-flex justify-content-between">
          <span>Reste à effectuer</span>
          <strong>{{ $resteAEffectuer }}</strong>
        </div>
      </div>

      @if ($paiement->notes)
        <p class="text-muted mb-4">{{ $paiement->notes }}</p>
      @endif

      <div class="d-flex justify-content-between mt-5">
        <div>
          <div class="text-muted small">Enregistré par</div>
          <div>{{ $auteur !== '' ? $auteur : '—' }}</div>
        </div>
        <div class="text-end">
          <div class="text-muted small">Signature</div>
          <div class="mt-4 border-top" style="width: 160px;"></div>
        </div>
      </div>
    </div>
  </div>
@endsection

@push('head')
<style>
  @media print {
    #layout-menu,
    #layout-navbar,
    .recu-actions,
    .content-footer { display: none !important; }
    .layout-page,
    .content-wrapper,
    .container-xxl { padding: 0 !important; margin: 0 !important; }
    .recu-paiement { box-shadow: none !important; border: 0 !important; max-width: none !important; }
  }
</style>
@endpush
