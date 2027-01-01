<?php

namespace App\Models\LocationVente;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalairePaiement extends Model
{
    protected $table = 'location_vente_salaire_paiements';

    protected $fillable = [
        'salaire_id',
        'mois',
        'paye',
        'date_paiement',
    ];

    protected function casts(): array
    {
        return [
            'salaire_id' => 'integer',
            'mois' => 'date',
            'paye' => 'boolean',
            'date_paiement' => 'date',
        ];
    }

    public function salaire(): BelongsTo
    {
        return $this->belongsTo(SalaireFonctionnement::class, 'salaire_id');
    }
}
