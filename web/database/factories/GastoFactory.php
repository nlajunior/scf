<?php

namespace Database\Factories;

use App\Models\Categoria;
use App\Models\Gasto;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Gasto>
 */
class GastoFactory extends Factory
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
            // A categoria pertence ao mesmo usuário do gasto (RN04).
            'categoria_id' => fn (array $atributos) => Categoria::factory()->create(['user_id' => $atributos['user_id']]),
            'descricao' => fake()->sentence(3),
            'valor' => number_format(fake()->randomFloat(2, 1, 500), 2, '.', ''),
            'data' => fake()->dateTimeBetween('-1 year', 'now')->format('Y-m-d'),
        ];
    }
}
