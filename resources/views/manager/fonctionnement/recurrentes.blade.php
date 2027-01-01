@extends('layout.app')

@section('title', 'Dépenses récurrentes')

@section('content')
  @php($fcfa = fn ($montant) => number_format((int) $montant, 0, ',', ' ').' FCFA')
  @php($salaireEdition = old('_formulaire') === 'salaire' && old('_salaire_id'))
  @php($salaireMontantSaisi = old('montant_mensuel'))
  @php($salaireMontantAffiche = ($salaireMontantSaisi !== null && $salaireMontantSaisi !== '') ? number_format((int) preg_replace('/\D+/', '', (string) $salaireMontantSaisi), 0, ',', ' ') : '')

  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
      <h4 class="mb-1">Dépenses récurrentes</h4>
      <p class="text-muted mb-0">Les salaires sont des charges fixes, définies une fois et comptées chaque mois. Marquez chaque salaire payé ou non payé. Ces montants ne s’ajoutent pas aux contrats.</p>
    </div>
  </div>

  <div class="row mb-4">
    <div class="col-sm-6 col-xl-4 mb-4">
      <div class="card h-100">
        <div class="card-body d-flex justify-content-between align-items-center">
          <div>
            <span class="d-block mb-1">Total dépenses récurrentes</span>
            <h4 class="card-title mb-0">{{ $fcfa($stats['recurrentes']) }}</h4>
            <small class="text-muted">Chaque mois</small>
          </div>
          <span class="avatar-initial rounded bg-label-primary p-2"><i class="icon-base bx bx-group icon-md"></i></span>
        </div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-4 mb-4">
      <div class="card h-100">
        <div class="card-body d-flex justify-content-between align-items-center">
          <div>
            <span class="d-block mb-1">Payé ce mois</span>
            <h4 class="card-title mb-0">{{ $fcfa($stats['paye']) }}</h4>
          </div>
          <span class="avatar-initial rounded bg-label-success p-2"><i class="icon-base bx bx-check-circle icon-md"></i></span>
        </div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-4 mb-4">
      <div class="card h-100">
        <div class="card-body d-flex justify-content-between align-items-center">
          <div>
            <span class="d-block mb-1">Non payé ce mois</span>
            <h4 class="card-title mb-0">{{ $fcfa($stats['non_paye']) }}</h4>
          </div>
          <span class="avatar-initial rounded bg-label-warning p-2"><i class="icon-base bx bx-time-five icon-md"></i></span>
        </div>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div>
        <h5 class="mb-0">Salaires</h5>
        <small class="text-muted">Montant mensuel fixe, repris automatiquement chaque mois.</small>
      </div>
      <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalSalaire" id="boutonNouveauSalaire">
        <i class="icon-base bx bx-plus me-1"></i> Ajouter un salaire
      </button>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>Personne</th>
            <th>Fonction</th>
            <th>Depuis</th>
            <th>Statut</th>
            <th>Paiement</th>
            <th class="text-end">Salaire mensuel</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($salaires as $salaire)
            <tr>
              <td class="fw-medium">{{ $salaire->nom }}</td>
              <td>{{ $salaire->fonction ?: '—' }}</td>
              <td>{{ $salaire->date_debut->format('d/m/Y') }}</td>
              <td>
                @if ($salaire->actif)
                  <span class="badge bg-label-success">Actif</span>
                @else
                  <span class="badge bg-label-secondary">Arrêté{{ $salaire->date_fin ? ' le '.$salaire->date_fin->format('d/m/Y') : '' }}</span>
                @endif
              </td>
              <td>
                @if ($salaire->concerneMois())
                  @if ($salaire->estPayeCeMois())
                    <span class="badge bg-label-success">Payé</span>
                  @else
                    <span class="badge bg-label-warning">Non payé</span>
                  @endif
                @else
                  <span class="text-muted">—</span>
                @endif
              </td>
              <td class="text-end fw-medium">{{ $fcfa($salaire->montant_mensuel) }}</td>
              <td class="text-end text-nowrap">
                @if ($salaire->concerneMois())
                  <form method="POST" action="{{ route('manager.fonctionnement.salaires.paiement', $salaire) }}" class="d-inline">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="paye" value="{{ $salaire->estPayeCeMois() ? 0 : 1 }}">
                    <button type="submit" class="btn btn-sm {{ $salaire->estPayeCeMois() ? 'btn-outline-secondary' : 'btn-success' }}">
                      {{ $salaire->estPayeCeMois() ? 'Non payé' : 'Payé' }}
                    </button>
                  </form>
                @endif
                <button
                  type="button"
                  class="btn btn-sm btn-icon btn-primary"
                  title="Modifier"
                  data-bs-toggle="modal"
                  data-bs-target="#modalSalaire"
                  data-salaire-id="{{ $salaire->id }}"
                  data-url="{{ route('manager.fonctionnement.salaires.update', $salaire) }}"
                  data-utilisateur-id="{{ $salaire->utilisateur_id }}"
                  data-montant="{{ number_format((int) $salaire->montant_mensuel, 0, ',', ' ') }}"
                  data-debut="{{ $salaire->date_debut->toDateString() }}"
                  data-fin="{{ $salaire->date_fin?->toDateString() }}"
                  data-notes="{{ $salaire->notes }}">
                  <i class="bx bx-edit-alt"></i>
                </button>
                @if ($salaire->actif)
                  <button
                    type="button"
                    class="btn btn-sm btn-icon btn-outline-danger"
                    title="Arrêter"
                    data-bs-toggle="modal"
                    data-bs-target="#modalConfirmation"
                    data-confirm-titre="Arrêter un salaire"
                    data-confirm-texte="Arrêter le salaire de {{ $salaire->nom }} ({{ $fcfa($salaire->montant_mensuel) }} / mois) ?"
                    data-confirm-url="{{ route('manager.fonctionnement.salaires.arreter', $salaire) }}"
                    data-confirm-method="PATCH">
                    <i class="icon-base bx bx-stop-circle"></i>
                  </button>
                @endif
                <button
                  type="button"
                  class="btn btn-sm btn-icon btn-danger"
                  title="Supprimer"
                  data-bs-toggle="modal"
                  data-bs-target="#modalConfirmation"
                  data-confirm-titre="Supprimer un salaire"
                  data-confirm-texte="Supprimer le salaire de {{ $salaire->nom }} ({{ $fcfa($salaire->montant_mensuel) }} / mois) ?"
                  data-confirm-url="{{ route('manager.fonctionnement.salaires.destroy', $salaire) }}">
                  <i class="bx bx-trash"></i>
                </button>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="text-center py-4 text-muted">Aucun salaire défini. Ajoutez un salaire mensuel une seule fois.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="modal fade" id="modalSalaire" tabindex="-1" aria-labelledby="modalSalaireTitre" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form method="POST" action="{{ $salaireEdition ? route('manager.fonctionnement.salaires.update', old('_salaire_id')) : route('manager.fonctionnement.salaires.store') }}" id="formSalaire">
          @csrf
          <input type="hidden" name="_method" id="salaireMethode" value="{{ $salaireEdition ? 'PUT' : 'POST' }}">
          <input type="hidden" name="_formulaire" value="salaire">
          <input type="hidden" name="_salaire_id" id="salaireId" value="{{ old('_salaire_id') }}">
          <div class="modal-header">
            <h5 class="modal-title" id="modalSalaireTitre">{{ $salaireEdition ? 'Modifier le salaire' : 'Ajouter un salaire' }}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3">
              <label class="form-label" for="salaireUtilisateur">Personne</label>
              <select name="utilisateur_id" id="salaireUtilisateur" class="form-select @error('utilisateur_id') is-invalid @enderror" required>
                <option value="">Choisir un manager</option>
                @foreach ($managers as $manager)
                  @php($dejaSalarie = in_array($manager->id, $managersAvecSalaire, true))
                  <option
                    value="{{ $manager->id }}"
                    data-occupe="{{ $dejaSalarie ? '1' : '0' }}"
                    @selected((string) old('utilisateur_id') === (string) $manager->id)
                    @disabled($dejaSalarie && (string) old('utilisateur_id') !== (string) $manager->id)
                  >{{ $manager->nomComplet() }} — {{ $manager->libelleRoleManager() }}</option>
                @endforeach
              </select>
              <div class="form-text">Uniquement les managers et managers admin.</div>
              @error('utilisateur_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="mb-3">
              <label class="form-label" for="salaireMontant">Salaire mensuel (FCFA)</label>
              <input type="text" name="montant_mensuel" id="salaireMontant" inputmode="numeric" autocomplete="off" class="form-control js-montant @error('montant_mensuel') is-invalid @enderror" value="{{ $salaireMontantAffiche }}" placeholder="120 000" required>
              @error('montant_mensuel') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="mb-3">
              <label class="form-label" for="salaireDebut">Début</label>
              <input type="date" name="date_debut" id="salaireDebut" class="form-control @error('date_debut') is-invalid @enderror" value="{{ old('date_debut', now()->toDateString()) }}" required>
              @error('date_debut') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="mb-3">
              <label class="form-label" for="salaireFin">Fin</label>
              <input type="date" name="date_fin" id="salaireFin" class="form-control @error('date_fin') is-invalid @enderror" value="{{ old('date_fin') }}">
              <div class="form-text">Laissez vide tant que le salaire continue.</div>
              @error('date_fin') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div>
              <label class="form-label" for="salaireNotes">Notes</label>
              <input type="text" name="notes" id="salaireNotes" class="form-control @error('notes') is-invalid @enderror" value="{{ old('notes') }}" placeholder="Optionnel" maxlength="1000">
              @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
            <button type="submit" class="btn btn-primary">Enregistrer</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  @include('manager._confirmation')
@endsection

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

    var modal = document.getElementById('modalSalaire');
    var form = document.getElementById('formSalaire');
    var methode = document.getElementById('salaireMethode');
    var salaireId = document.getElementById('salaireId');
    var titre = document.getElementById('modalSalaireTitre');
    var utilisateur = document.getElementById('salaireUtilisateur');
    var montant = document.getElementById('salaireMontant');
    var debut = document.getElementById('salaireDebut');
    var fin = document.getElementById('salaireFin');
    var notes = document.getElementById('salaireNotes');
    var creation = @json(route('manager.fonctionnement.salaires.store'));
    var debutDefaut = @json(now()->toDateString());
    if (!modal || !form) return;

    function majOptions(utilisateurCourant) {
      Array.prototype.forEach.call(utilisateur.options, function (option) {
        if (!option.value) return;
        var occupe = option.dataset.occupe === '1';
        option.disabled = occupe && option.value !== String(utilisateurCourant || '');
      });
    }

    function vider() {
      form.action = creation;
      methode.value = 'POST';
      salaireId.value = '';
      titre.textContent = 'Ajouter un salaire';
      utilisateur.value = '';
      montant.value = '';
      debut.value = debutDefaut;
      fin.value = '';
      notes.value = '';
      majOptions('');
    }

    modal.addEventListener('show.bs.modal', function (event) {
      var bouton = event.relatedTarget;
      if (!bouton || bouton.id === 'boutonNouveauSalaire') {
        if (bouton) vider();
        return;
      }
      form.action = bouton.dataset.url || creation;
      methode.value = 'PUT';
      salaireId.value = bouton.dataset.salaireId || '';
      titre.textContent = 'Modifier le salaire';
      majOptions(bouton.dataset.utilisateurId || '');
      utilisateur.value = bouton.dataset.utilisateurId || '';
      montant.value = bouton.dataset.montant || '';
      debut.value = bouton.dataset.debut || debutDefaut;
      fin.value = bouton.dataset.fin || '';
      notes.value = bouton.dataset.notes || '';
    });

    @if ($errors->any() && old('_formulaire') === 'salaire')
      bootstrap.Modal.getOrCreateInstance(modal).show();
    @endif
  });
</script>
@endpush
