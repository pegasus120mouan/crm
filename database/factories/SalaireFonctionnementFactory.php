<?php

namespace Database\Factories;

use App\Models\LocationVente\SalaireFonctionnement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SalaireFonctionnement>
 */
class SalaireFonctionnementFactory extends Factory
{
    protected $model = SalaireFonctionnement::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'utilisateur_id' => null,
            'nom' => fake()->name(),
            'fonction' => 'Manager',
            'montant_mensuel' => 120000,
            'date_debut' => now()->startOfMonth()->toDateString(),
            'date_fin' => null,
            'notes' => null,
            'actif' => true,
        ];
    }

    public function arrete(): static
    {
        return $this->state(fn (array $attributes) => [
            'actif' => false,
            'date_fin' => now()->toDateString(),
        ]);
    }
}
