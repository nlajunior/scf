<?php

namespace Database\Seeders;

use App\Actions\Categorias\CriarCategoriasIniciais;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Cria um usuário com 10.000 gastos para medir a listagem (RNF07).
 *
 * docker compose exec app php artisan db:seed --class=DesempenhoSeeder
 *
 * Pode ser executado de novo: os gastos do usuário são recriados. Não roda
 * em produção.
 */
class DesempenhoSeeder extends Seeder
{
    public const EMAIL = 'desempenho@example.test';

    public const QUANTIDADE = 10_000;

    private const DESCRICOES = [
        'Supermercado', 'Padaria', 'Feira', 'Restaurante', 'Aluguel',
        'Conta de luz', 'Conta de água', 'Internet', 'Combustível', 'Ônibus',
        'Aplicativo de transporte', 'Farmácia', 'Consulta médica', 'Cinema',
        'Streaming', 'Livro', 'Presente', 'Academia', 'Lanche', 'Manutenção',
    ];

    public function run(CriarCategoriasIniciais $criarCategoriasIniciais): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('O DesempenhoSeeder não roda em produção.');
        }

        DB::transaction(function () use ($criarCategoriasIniciais) {
            $user = User::firstOrCreate(
                ['email' => self::EMAIL],
                ['name' => 'Teste de desempenho', 'password' => 'password'],
            );

            // A conta precisa do e-mail confirmado para abrir a listagem (RN13).
            if (! $user->hasVerifiedEmail()) {
                $user->markEmailAsVerified();
            }

            if (! $user->categorias()->exists()) {
                $criarCategoriasIniciais->handle($user);
            }

            $user->gastos()->delete();

            $categorias = $user->categorias()->pluck('id')->all();
            $hoje = CarbonImmutable::today();
            $agora = now();

            // Inserção em lotes de 1.000 linhas, sem montar um model por gasto.
            foreach (array_chunk(range(1, self::QUANTIDADE), 1_000) as $lote) {
                $user->gastos()->insert(array_map(fn () => [
                    'user_id' => $user->id,
                    'categoria_id' => $categorias[array_rand($categorias)],
                    'descricao' => self::DESCRICOES[array_rand(self::DESCRICOES)],
                    // Centavos inteiros convertidos em texto: sem ponto
                    // flutuante (RNF08). De R$ 1,00 a R$ 800,00.
                    'valor' => number_format(random_int(100, 80_000) / 100, 2, '.', ''),
                    // Nos últimos três anos, sem datas futuras (RN02).
                    'data' => $hoje->subDays(random_int(0, 3 * 365))->toDateString(),
                    'created_at' => $agora,
                    'updated_at' => $agora,
                ], $lote));
            }
        });
    }
}
