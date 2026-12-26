<?php

use App\Actions\Conta\AtualizarAvatar;
use App\Actions\Conta\ExcluirConta;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
});

function comFoto(User $user): string
{
    app(AtualizarAvatar::class)->handle($user, UploadedFile::fake()->image('foto.jpg', 200, 200));

    return (string) $user->refresh()->avatar;
}

// T7.16, CA7.15, RN11 e RN19
test('excluir uma conta com foto remove a pasta da foto e mantém a de outro usuário (T7.16)', function () {
    $user = User::factory()->create();
    comFoto($user);
    $outro = User::factory()->create();
    $fotoDoOutro = comFoto($outro);

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/');

    $this->assertModelMissing($user);
    expect(Storage::disk('local')->directories('avatars'))->toBe(["avatars/{$outro->id}"]);
    Storage::disk('local')->assertExists($fotoDoOutro);
});

test('se a transação falhar, a foto da conta continua no disco', function () {
    $user = User::factory()->create();
    $foto = comFoto($user);

    try {
        DB::transaction(function () use ($user) {
            app(ExcluirConta::class)->handle($user);

            throw new RuntimeException('Falha depois de excluir');
        });
    } catch (RuntimeException) {
    }

    $this->assertModelExists($user);
    Storage::disk('local')->assertExists($foto);
});
