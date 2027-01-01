<?php

namespace App\Models\LocationVente;

use Illuminate\Database\Eloquent\Model;

class DepenseFonctionnement extends Model
{
    public const CATEGORIE_SALAIRE = 'salaire';

    public const CATEGORIE_LOCAL = 'local';

    public const CATEGORIE_INTERNET = 'internet';

    public const CATEGORIE_TELEPHONE = 'telephone';

    public const CATEGORIE_ABONNEMENT = 'abonnement';

    public const CATEGORIE_AUTRE = 'autre';

    public const CATEGORIES = [
        self::CATEGORIE_LOCAL => 'Local',
        self::CATEGORIE_INTERNET => 'Internet',
        self::CATEGORIE_TELEPHONE => 'Téléphone',
        self::CATEGORIE_ABONNEMENT => 'Abonnement',
        self::CATEGORIE_AUTRE => 'Autre fonctionnement',
    ];

    protected $table = 'location_vente_depenses_fonctionnement';

    protected $fillable = [
        'categorie',
        'date_depense',
        'montant',
        'libelle',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'date_depense' => 'date',
            'montant' => 'integer',
        ];
    }

    public function libelleCategorie(): string
    {
        return self::CATEGORIES[$this->categorie] ?? $this->categorie;
    }
}
