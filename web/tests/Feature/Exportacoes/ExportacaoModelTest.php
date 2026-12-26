<?php

use App\Enums\StatusExportacao;
use App\Models\Exportacao;
use App\Models\User;

test('a exportação nasce em processamento, com os filtros guardados', function () {
    $user = User::factory()->create();

    $exportacao = $user->exportacoes()->create([
        'filtros' => ['inicio' => '2026-03-01', 'fim' => '2026-03-31', 'categoria_id' => 7],
    ])->fresh();

    expect($exportacao->status)->toBe(StatusExportacao::Processando)
        // O MySQL reordena as chaves do JSON: compara sem a ordem.
        ->and($exportacao->filtros)->toEqual(['inicio' => '2026-03-01', 'fim' => '2026-03-31', 'categoria_id' => 7])
        ->and($exportacao->caminho)->toBeNull()
        ->and($exportacao->user->is($user))->toBeTrue();
});

test('só a exportação concluída e dentro das 24 horas está disponível (RN12)', function () {
    $concluida = Exportacao::factory()->concluida()->create();

    expect($concluida->disponivel())->toBeTrue()
        ->and(Exportacao::factory()->create()->disponivel())->toBeFalse()
        ->and(Exportacao::factory()->comFalha()->create()->disponivel())->toBeFalse();

    $this->travel(Exportacao::HORAS_DISPONIVEL)->hours();
    expect($concluida->fresh()->disponivel())->toBeFalse();
});

test('os status têm rótulos em português (CA5.9)', function () {
    expect(array_map(fn (StatusExportacao $status) => $status->rotulo(), StatusExportacao::cases()))
        ->toBe(['Em processamento', 'Concluída', 'Com falha', 'Expirada']);
});

test('a policy só libera a exportação ao dono (RN05)', function () {
    $exportacao = Exportacao::factory()->create();

    expect($exportacao->user->can('view', $exportacao))->toBeTrue()
        ->and(User::factory()->create()->can('view', $exportacao))->toBeFalse();
});
