@extends('layout.app')

@section('title', 'Autres dépenses')

@section('content')
  @php($fcfa = fn ($montant) => number_format((int) $montant, 0, ',', ' ').' FCFA')
  @php($montantSaisi = old('montant'))
  @php($montantAffiche = ($montantSaisi !== null && $montantSaisi !== '') ? number_format((int) preg_replace('/\D+/', '', (string) $montantSaisi), 0, ',', ' ') : '')

  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
      <h4 class="mb-1">Autres dépenses</h4>
      <p class="text-muted mb-0">Local, internet, téléphone et abonnements restent des dépenses ponctuelles. Ces montants ne s’ajoutent pas aux contrats.</p>
    </div>
  </div>

  <div class="row mb-4">
    <div class="col-sm-6 col-xl-4 mb-4">
      <div class="card h-100">
        <div class="card-body d-flex justify-content-between align-items-center">
          <div>
            <span class="d-block mb-1">Dépensé ce mois</span>
            <h4 class="card-title mb-0">{{ $fcfa($stats['mois']) }}</h4>
          </div>
          <span class="avatar-initial rounded bg-label-warning p-2"><i class="icon-base bx bx-wallet icon-md"></i></span>
        </div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-4 mb-4">
      <div class="card h-100">
        <div class="card-body d-flex justify-content-between align-items-center">
          <div>
            <span class="d-block mb-1">Local ce mois</span>
            <h4 class="card-title mb-0">{{ $fcfa($stats['local']) }}</h4>
          </div>
          <span class="avatar-initial rounded bg-label-info p-2"><i class="icon-base bx bx-building-house icon-md"></i></span>
        </div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-4 mb-4">
      <div class="card h-100">
        <div class="card-body d-flex justify-content-between align-items-center">
          <div>
            <span class="d-block mb-1">Autres ce mois</span>
            <h4 class="card-title mb-0">{{ $fcfa($stats['autres']) }}</h4>
          </div>
          <span class="avatar-initial rounded bg-label-success p-2"><i class="icon-base bx bx-wifi icon-md"></i></span>
        </div>
      </div>
    </div>
  </div>

  <div class="card mb-4">
    <div class="card-header"><h5 class="mb-0">Nouvelle dépense</h5></div>
    <div class="card-body">
      <form method="POST" action="{{ route('manager.fonctionnement.store') }}">
        @csrf
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label" for="fonctionnementCategorie">Catégorie</label>
            <select name="categorie" id="fonctionnementCategorie" class="form-select @error('categorie') is-invalid @enderror" required>
              <option value="">Choisir</option>
              @foreach ($categories as $valeur => $libelle)
                <option value="{{ $valeur }}" @selected(old('categorie') === $valeur)>{{ $libelle }}</option>
              @endforeach
            </select>
            @error('categorie') <div class="invalid-feedback">{{ $message }}</div> @enderror
          </div>
          <div class="col-md-8">
            <label class="form-label" for="fonctionnementLibelle">Libellé</label>
            <input type="text" name="libelle" id="fonctionnementLibelle" class="form-control @error('libelle') is-invalid @enderror" value="{{ old('libelle') }}" placeholder="Ex : Loyer, Internet Orange…" maxlength="255" required>
            @error('libelle') <div class="invalid-feedback">{{ $message }}</div> @enderror
          </div>
          <div class="col-md-4">
            <label class="form-label" for="fonctionnementMontant">Montant (FCFA)</label>
            <input type="text" name="montant" id="fonctionnementMontant" inputmode="numeric" autocomplete="off" class="form-control js-montant @error('montant') is-invalid @enderror" value="{{ $montantAffiche }}" placeholder="150 000" required>
            @error('montant') <div class="invalid-feedback">{{ $message }}</div> @enderror
          </div>
          <div class="col-md-4">
            <label class="form-label" for="fonctionnementDate">Date</label>
            <div class="depense-date position-relative">
              <input type="date" name="date_depense" id="fonctionnementDate" class="form-control pe-5 @error('date_depense') is-invalid @enderror" value="{{ old('date_depense', now()->toDateString()) }}" required>
              <button type="button" class="depense-date-bouton" id="fonctionnementDateCalendrier" aria-label="Ouvrir le calendrier">
                <i class="bx bx-calendar"></i>
              </button>
              <input type="date" id="fonctionnementDateNative" class="depense-date-native" tabindex="-1" aria-hidden="true" value="{{ old('date_depense', now()->toDateString()) }}">
            </div>
            @error('date_depense') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
          </div>
          <div class="col-md-4">
            <label class="form-label" for="fonctionnementNotes">Notes</label>
            <input type="text" name="notes" id="fonctionnementNotes" class="form-control @error('notes') is-invalid @enderror" value="{{ old('notes') }}" placeholder="Optionnel" maxlength="1000">
            @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
          </div>
        </div>
        <div class="d-flex justify-content-end mt-3">
          <button type="submit" class="btn btn-primary">Enregistrer la dépense</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h5 class="mb-0">Historique</h5>
      <form method="GET" action="{{ route('manager.fonctionnement.autres') }}" class="d-flex gap-2">
        <select name="categorie" class="form-select form-select-sm" onchange="this.form.submit()">
          <option value="">Toutes les catégories</option>
          @foreach ($categories as $valeur => $libelle)
            <option value="{{ $valeur }}" @selected($categorie === $valeur)>{{ $libelle }}</option>
          @endforeach
        </select>
      </form>
    </div>
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead>
          <tr>
            <th>Date</th>
            <th>Catégorie</th>
            <th>Libellé</th>
            <th>Notes</th>
            <th class="text-end">Montant</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($depenses as $depense)
            <tr>
              <td>{{ $depense->date_depense->format('d/m/Y') }}</td>
              <td><span class="badge bg-label-primary">{{ $depense->libelleCategorie() }}</span></td>
              <td>{{ $depense->libelle }}</td>
              <td>{{ $depense->notes ?: '—' }}</td>
              <td class="text-end fw-medium">{{ $fcfa($depense->montant) }}</td>
              <td class="text-end">
                <button
                  type="button"
                  class="btn btn-sm btn-icon btn-outline-danger"
                  title="Annuler"
                  data-bs-toggle="modal"
                  data-bs-target="#modalConfirmation"
                  data-confirm-titre="Annuler une dépense"
                  data-confirm-texte="Annuler {{ $depense->libelle }} ({{ $fcfa($depense->montant) }}) ?"
                  data-confirm-url="{{ route('manager.fonctionnement.destroy', $depense) }}">
                  <i class="icon-base bx bx-trash"></i>
                </button>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="text-center py-4 text-muted">Aucune dépense de fonctionnement enregistrée</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if ($depenses->hasPages())
      <div class="card-footer">{{ $depenses->links() }}</div>
    @endif
  </div>

  @include('manager._confirmation')
@endsection

@push('head')
<style>
  .depense-date-bouton {
    position: absolute;
    top: 0;
    right: 0;
    width: 2.5rem;
    height: 100%;
    border: 0;
    background: transparent;
    color: #697a8d;
  }
  .depense-date-native {
    position: absolute;
    width: 1px;
    height: 1px;
    opacity: 0;
    pointer-events: none;
    border: 0;
    padding: 0;
  }
</style>
@endpush

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    function formater(valeur) {
      var chiffres = String(valeur == null ? '' : valeur).replace(/\D/g, '').replace(/^0+(?=\d)/, '');
      return chiffres.replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    }

    document.querySelectorAll('.js-montant').forEach(function (champ) {
      champ.addEventListener('input', function () {
        var curseur = champ.selectionStart || 0;
        var chiffresAvant = champ.value.slice(0, curseur).replace(/\D/g, '').length;
        champ.value = formater(champ.value);
        var position = 0;
        var vus = 0;
        while (position < champ.value.length && vus < chiffresAvant) {
          if (/\d/.test(champ.value.charAt(position))) {
            vus++;
          }
          position++;
        }
        champ.setSelectionRange(position, position);
      });
    });

    var calendrier = document.getElementById('fonctionnementDateCalendrier');
    var natif = document.getElementById('fonctionnementDateNative');
    var champDate = document.getElementById('fonctionnementDate');
    if (calendrier && natif && champDate) {
      calendrier.addEventListener('click', function () {
        if (champDate.value) {
          natif.value = champDate.value;
        }
        if (typeof natif.showPicker === 'function') {
          try {
            natif.showPicker();
            return;
          } catch (e) {}
        }
        natif.focus();
      });
      natif.addEventListener('change', function () {
        champDate.value = natif.value;
      });
    }
  });
</script>
@endpush
