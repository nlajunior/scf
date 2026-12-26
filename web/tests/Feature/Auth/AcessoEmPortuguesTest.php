<?php

use App\Models\User;
use App\Notifications\RedefinirSenha;

// T3.3: o login vazio devolve as mensagens em português, junto aos campos.
test('o login vazio mostra os erros em português', function () {
    $this->post(route('login.store'), ['email' => '', 'password' => ''])
        ->assertSessionHasErrors([
            'email' => 'O campo e-mail é obrigatório.',
            'password' => 'O campo senha é obrigatório.',
        ]);
});

test('o login com senha errada mostra o erro em português', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'senha-errada'])
        ->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);
});

test('o cadastro mostra os erros em português', function () {
    User::factory()->create(['email' => 'usado@example.com']);

    $this->post(route('register.store'), [
        'name' => '',
        'email' => 'usado@example.com',
        'password' => 'senha123',
        'password_confirmation' => 'outra-senha',
    ])->assertSessionHasErrors([
        'name' => 'O campo nome é obrigatório.',
        'email' => 'Este e-mail já está cadastrado.',
        'password' => 'A confirmação da senha não confere.',
    ]);
});

test('a recuperação de senha responde em português', function () {
    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => 'inexistente@example.com'])
        ->assertSessionHasErrors(['email' => 'Não encontramos um usuário com esse e-mail.']);

    $this->post(route('password.email'), ['email' => $user->email])
        ->assertSessionHas('status', 'Enviamos o link de redefinição de senha para o seu e-mail.');
});

test('o link de redefinição inválido mostra o erro em português', function () {
    $user = User::factory()->create();

    $this->post(route('password.update'), [
        'token' => 'token-invalido',
        'email' => $user->email,
        'password' => 'nova-senha-123',
        'password_confirmation' => 'nova-senha-123',
    ])->assertSessionHasErrors(['email' => 'Este link de redefinição de senha é inválido ou expirou.']);
});

test('o e-mail de recuperação sai inteiro em português', function () {
    $user = User::factory()->create();

    $html = (string) (new RedefinirSenha('token-de-teste'))->toMail($user)->render();

    expect($html)
        ->toContain('Olá!')
        ->toContain('Redefinir senha')
        ->toContain('Atenciosamente,')
        ->toContain('Se o botão')
        ->toContain('Todos os direitos reservados.')
        ->not->toContain('Hello')
        ->not->toContain('Regards')
        ->not->toContain('trouble clicking');
});
