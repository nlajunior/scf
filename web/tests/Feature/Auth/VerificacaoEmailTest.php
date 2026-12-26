<?php

use App\Models\Categoria;
use App\Models\Exportacao;
use App\Models\Gasto;
use App\Models\User;
use App\Notifications\VerificarEmail;
use App\Support\Filas;
use Illuminate\Auth\Events\Verified;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;

function linkDeVerificacao(User $user, ?string $hash = null, int $minutos = 60, ?int $id = null): string
{
    return URL::temporarySignedRoute('verification.verify', now()->addMinutes($minutos), [
        'id' => $id ?? $user->id,
        'hash' => $hash ?? sha1($user->email),
    ]);
}

// T6.5 e CA6.4
test('o cadastro envia o link de verificação e a conta começa sem e-mail confirmado (T6.5)', function () {
    Notification::fake();

    $this->post(route('register.store'), [
        'name' => 'Ana',
        'email' => 'ana@example.test',
        'password' => 'senha-forte-123',
        'password_confirmation' => 'senha-forte-123',
    ])->assertRedirect(route('dashboard', absolute: false));

    $user = User::where('email', 'ana@example.test')->firstOrFail();
    expect($user->hasVerifiedEmail())->toBeFalse();
    Notification::assertSentTo($user, VerificarEmail::class);
});

test('o link de verificação vai pela fila de e-mails, depois do commit', function () {
    Queue::fake();

    $this->post(route('register.store'), [
        'name' => 'Ana',
        'email' => 'ana@example.test',
        'password' => 'senha-forte-123',
        'password_confirmation' => 'senha-forte-123',
    ]);

    Queue::assertPushedOn(Filas::EMAILS, SendQueuedNotifications::class, function (SendQueuedNotifications $job) {
        return $job->notification instanceof VerificarEmail && $job->notification->afterCommit === true;
    });
});

test('o e-mail de verificação está em português e informa a validade do link', function () {
    $user = User::factory()->unverified()->create();
    $mensagem = (new VerificarEmail)->toMail($user);

    expect($mensagem->subject)->toBe('Confirme seu e-mail')
        ->and($mensagem->actionText)->toBe('Confirmar e-mail')
        ->and($mensagem->outroLines)->toContain('Este link expira em 60 minutos.')
        ->and($mensagem->actionUrl)->toContain('/email/verify/'.$user->id.'/');
});

// T6.6 e CA6.5
test('sem e-mail confirmado, as telas do domínio levam ao aviso de verificação (T6.6)', function (string $rota) {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->get(route($rota))->assertRedirect(route('verification.notice'));
})->with(['dashboard', 'gastos.index', 'gastos.create', 'categorias.index', 'resumo.index', 'exportacoes.index']);

test('sem e-mail confirmado, não é possível gravar nada no domínio (T6.6)', function () {
    $user = User::factory()->unverified()->create();
    $categoria = Categoria::factory()->for($user)->create();

    $this->actingAs($user)
        ->post(route('gastos.store'), ['descricao' => 'Feira', 'valor' => '10,00', 'data' => today()->toDateString(), 'categoria_id' => $categoria->id])
        ->assertRedirect(route('verification.notice'));
    $this->actingAs($user)->post(route('categorias.store'), ['nome' => 'Pets'])->assertRedirect(route('verification.notice'));
    $this->actingAs($user)->post(route('exportacoes.store'))->assertRedirect(route('verification.notice'));

    expect(Gasto::count())->toBe(0)
        ->and(Exportacao::count())->toBe(0)
        ->and($user->categorias()->count())->toBe(1);
});

test('com o e-mail confirmado, as telas do domínio abrem', function (string $rota) {
    $this->actingAs(User::factory()->create())->get(route($rota))->assertOk();
})->with(['dashboard', 'gastos.index', 'categorias.index', 'resumo.index', 'exportacoes.index']);

// T6.7 e CA6.5
test('sem e-mail confirmado, as configurações continuam disponíveis (T6.7)', function (string $rota) {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->get(route($rota))->assertOk();
})->with(['profile.edit', 'appearance.edit', 'verification.notice']);

test('sem e-mail confirmado, a tela de segurança abre depois de confirmar a senha (T6.7)', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->get(route('security.edit'))->assertRedirect(route('password.confirm'));
    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'))
        ->assertOk();
});

test('sem e-mail confirmado, é possível excluir a conta e sair (T6.7)', function () {
    $user = User::factory()->unverified()->create();
    $this->actingAs($user)->post(route('logout'))->assertRedirect(route('home'));
    $this->assertGuest();

    $outro = User::factory()->unverified()->create();
    $this->actingAs($outro)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertRedirect('/');
    $this->assertModelMissing($outro);
});

test('a tela de verificação mostra a confirmação do reenvio', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->withSession(['status' => 'verification-link-sent'])
        ->get(route('verification.notice'))
        ->assertInertia(fn ($page) => $page->component('auth/VerifyEmail')->where('status', 'verification-link-sent'));
});

test('quem já confirmou o e-mail é levado ao painel ao abrir a tela de verificação', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('verification.notice'))
        ->assertRedirect(route('dashboard', absolute: false));
});

// T6.8 e CA6.6
test('o link válido confirma o e-mail e leva ao painel com uma mensagem (T6.8)', function () {
    $user = User::factory()->unverified()->create();
    Event::fake([Verified::class]);

    $this->actingAs($user)->get(linkDeVerificacao($user))
        ->assertRedirect(route('dashboard', absolute: false))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'E-mail confirmado.']);

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    Event::assertDispatched(Verified::class);
});

test('o link leva à página que o usuário tentou abrir antes de confirmar', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->get(route('gastos.index'));
    $this->actingAs($user)->get(linkDeVerificacao($user))->assertRedirect(route('gastos.index'));
});

test('um link com hash errado, de outro usuário, alterado ou vencido não confirma o e-mail (T6.8)', function (Closure $link, int $status) {
    $user = User::factory()->unverified()->create();
    Event::fake([Verified::class]);

    $this->actingAs($user)->get($link($user))->assertStatus($status);

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
    Event::assertNotDispatched(Verified::class);
})->with([
    'hash errado' => [fn (User $user) => linkDeVerificacao($user, hash: sha1('outro@example.test')), 403],
    'id de outro usuário' => [fn (User $user) => linkDeVerificacao($user, id: $user->id + 1000), 403],
    'assinatura alterada' => [fn (User $user) => linkDeVerificacao($user).'x', 403],
    'vencido' => [fn (User $user) => linkDeVerificacao($user, minutos: -1), 403],
]);

test('o link expira 60 minutos depois do envio (T6.8)', function () {
    $user = User::factory()->unverified()->create();
    $link = (fn () => $this->verificationUrl($user))->call(new VerificarEmail);

    $this->travel(61)->minutes();

    $this->actingAs($user)->get($link)->assertForbidden();
    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

// T6.9 e RN14
test('o pedido de um novo link envia o e-mail e mostra a confirmação (T6.9)', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->from(route('verification.notice'))
        ->post(route('verification.send'))
        ->assertRedirect(route('verification.notice'))
        ->assertSessionHas('status', 'verification-link-sent');

    Notification::assertSentTo($user, VerificarEmail::class);
});

test('o pedido de um novo link é limitado a 6 por minuto (T6.9)', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();

    foreach (range(1, 6) as $i) {
        $this->actingAs($user)->post(route('verification.send'))->assertRedirect();
    }
    $this->actingAs($user)->post(route('verification.send'))->assertTooManyRequests();

    Notification::assertSentToTimes($user, VerificarEmail::class, 6);
});

test('quem já confirmou o e-mail não recebe outro link (T6.9)', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('verification.send'))->assertRedirect(route('dashboard', absolute: false));

    Notification::assertNothingSent();
});
