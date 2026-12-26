<?php

use App\Actions\Categorias\CriarCategoriasIniciais;
use App\Models\User;

$dadosDoCadastro = [
    'name' => 'Pessoa Nova',
    'email' => 'nova@example.com',
    'password' => 'password',
    'password_confirmation' => 'password',
];

test('uma conta nova começa com as seis categorias iniciais (T1.1)', function () use ($dadosDoCadastro) {
    $this->post(route('register.store'), $dadosDoCadastro);

    $user = User::where('email', 'nova@example.com')->firstOrFail();

    expect($user->categorias()->pluck('nome')->all())
        ->toEqualCanonicalizing(['Alimentação', 'Moradia', 'Transporte', 'Saúde', 'Lazer', 'Outros']);
});

test('se as categorias iniciais falharem, a conta também não é criada', function () use ($dadosDoCadastro) {
    $this->mock(CriarCategoriasIniciais::class)
        ->shouldReceive('handle')
        ->andThrow(new RuntimeException('falha simulada'));

    $this->withoutExceptionHandling();

    expect(fn () => $this->post(route('register.store'), $dadosDoCadastro))
        ->toThrow(RuntimeException::class, 'falha simulada');

    expect(User::where('email', 'nova@example.com')->exists())->toBeFalse();
});
