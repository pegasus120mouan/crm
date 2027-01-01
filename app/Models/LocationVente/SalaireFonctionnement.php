<?php

namespace App\Models\LocationVente;

use App\Models\Utilisateur;
use Carbon\CarbonInterface;
use Database\Factories\SalaireFonctionnementFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalaireFonctionnement extends Model
{
    /** @use HasFactory<\Database\Factories\SalaireFonctionnementFactory> */
    use HasFactory;

    protected $table = 'location_vente_salaires';

    protected $fillable = [
        'utilisateur_id',
        'nom',
        'fonction',
        'montant_mensuel',
        'date_debut',
        'date_fin',
        'notes',
        'actif',
    ];

    protected function casts(): array
    {
        return [
            'utilisateur_id' => 'integer',
            'montant_mensuel' => 'integer',
            'date_debut' => 'date',
            'date_fin' => 'date',
            'actif' => 'boolean',
        ];
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'utilisateur_id');
    }

    public function paiements(): HasMany
    {
        return $this->hasMany(SalairePaiement::class, 'salaire_id');
    }

    public function estPayeCeMois(?CarbonInterface $mois = null): bool
    {
        $debut = ($mois ?? now())->copy()->startOfMonth()->toDateString();

        if ($this->relationLoaded('paiements')) {
            return $this->paiements->contains(
                fn (SalairePaiement $paiement) => $paiement->paye && $paiement->mois?->toDateString() === $debut
            );
        }

        return $this->paiements()
            ->whereDate('mois', $debut)
            ->where('paye', true)
            ->exists();
    }

    public function concerneMois(?CarbonInterface $mois = null): bool
    {
        $mois ??= now();
        $debut = $mois->copy()->startOfMonth();
        $fin = $mois->copy()->endOfMonth();

        if ($this->date_debut->gt($fin)) {
            return false;
        }

        return $this->date_fin === null || $this->date_fin->gte($debut);
    }

    /**
     * @param  Builder<SalaireFonctionnement>  $query
     * @return Builder<SalaireFonctionnement>
     */
    public function scopePourMois(Builder $query, CarbonInterface $mois): Builder
    {
        $debut = $mois->copy()->startOfMonth()->toDateString();
        $fin = $mois->copy()->endOfMonth()->toDateString();

        return $query
            ->whereDate('date_debut', '<=', $fin)
            ->where(function (Builder $query) use ($debut) {
                $query->whereNull('date_fin')
                    ->orWhereDate('date_fin', '>=', $debut);
            });
    }

    public static function montantPourMois(?CarbonInterface $mois = null): int
    {
        return (int) static::query()->pourMois($mois ?? now())->sum('montant_mensuel');
    }

    public function arreter(?CarbonInterface $dateFin = null): void
    {
        $this->update([
            'actif' => false,
            'date_fin' => ($dateFin ?? now())->toDateString(),
        ]);
    }

    protected static function newFactory(): SalaireFonctionnementFactory
    {
        return SalaireFonctionnementFactory::new();
    }
}
