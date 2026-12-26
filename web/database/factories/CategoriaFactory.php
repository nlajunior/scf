<?php

namespace Database\Factories;

use App\Models\Categoria;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Categoria>
 */
class CategoriaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nome' => fake()->unique()->words(2, true),
            'limite_mensal' => null,
        ];
    }

    /**
     * Categoria com limite mensal, como "500.00".
     */
    public function comLimite(string $limite = '500.00'): static
    {
        return $this->state(['limite_mensal' => $limite]);
    }
}
