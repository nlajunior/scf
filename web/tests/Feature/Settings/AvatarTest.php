<?php

use App\Actions\Conta\AtualizarAvatar;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    Storage::fake('local');
    $this->user = User::factory()->create();
});

/**
 * JPEG com a metade esquerda vermelha e a direita azul, com um bloco EXIF
 * opcional de orientação e de localização (GPS), montado à mão.
 */
function jpegComExif(int $largura, int $altura, ?int $orientacao = null, bool $localizacao = false): string
{
    $imagem = imagecreatetruecolor($largura, $altura);
    imagefilledrectangle($imagem, 0, 0, intdiv($largura, 2) - 1, $altura - 1, (int) imagecolorallocate($imagem, 255, 0, 0));
    imagefilledrectangle($imagem, intdiv($largura, 2), 0, $largura - 1, $altura - 1, (int) imagecolorallocate($imagem, 0, 0, 255));
    ob_start();
    imagejpeg($imagem, null, 95);
    $jpeg = (string) ob_get_clean();

    if ($orientacao === null && ! $localizacao) {
        return $jpeg;
    }

    // TIFF little-endian: cabeçalho, IFD0 (orientação e ponteiro do GPS),
    // IFD do GPS (latitude) e os números racionais da latitude.
    $quantidade = ($orientacao !== null ? 1 : 0) + ($localizacao ? 1 : 0);
    $inicioDoGps = 8 + 2 + 12 * $quantidade + 4;
    $entradas = '';
    if ($orientacao !== null) {
        $entradas .= pack('vvVvv', 0x0112, 3, 1, $orientacao, 0);
    }
    if ($localizacao) {
        $entradas .= pack('vvVV', 0x8825, 4, 1, $inicioDoGps);
    }
    $tiff = "II*\0".pack('V', 8).pack('v', $quantidade).$entradas.pack('V', 0);

    if ($localizacao) {
        $inicioDosDados = $inicioDoGps + 2 + 12 * 2 + 4;
        $tiff .= pack('v', 2)
            .pack('vvVa4', 0x0001, 2, 2, 'S')
            .pack('vvVV', 0x0002, 5, 3, $inicioDosDados)
            .pack('V', 0)
            .pack('V6', 3, 1, 43, 1, 0, 1);
    }

    $app1 = "Exif\0\0".$tiff;

    return substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($app1) + 2).$app1.substr($jpeg, 2);
}

function arquivoDoAvatar(User $user): string
{
    $user->refresh();
    expect($user->avatar)->not->toBeNull();

    return (string) Storage::disk('local')->get((string) $user->avatar);
}

function enviarAvatar(User $user, ?UploadedFile $arquivo): TestResponse
{
    return test()->actingAs($user)->post(route('avatar.update'), ['avatar' => $arquivo]);
}

// T7.10, CA7.10, CA7.13, RF25 e RN19
test('aceita JPG, PNG e WebP e grava WebP de 256 × 256 px (T7.10)', function (string $nome, int $largura, int $altura) {
    enviarAvatar($this->user, UploadedFile::fake()->image($nome, $largura, $altura))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $this->user->refresh();
    expect($this->user->avatar)->toMatch('#^avatars/'.$this->user->id.'/[0-9a-f-]{36}\.webp$#');

    $dimensoes = getimagesizefromstring(arquivoDoAvatar($this->user));
    expect($dimensoes[0])->toBe(256)
        ->and($dimensoes[1])->toBe(256)
        ->and($dimensoes['mime'])->toBe('image/webp');
})->with([
    'JPG retrato' => ['foto.jpg', 300, 800],
    'PNG paisagem' => ['foto.png', 1200, 400],
    'WebP pequena' => ['foto.webp', 100, 100],
]);

// T7.11, CA7.12, RN18 e RNF05
test('recusa arquivos de outro tipo, grandes ou fora das dimensões, com erro em português (T7.11)', function (Closure $arquivo, string $mensagem) {
    enviarAvatar($this->user, $arquivo())->assertSessionHasErrors(['avatar' => $mensagem]);

    expect($this->user->refresh()->avatar)->toBeNull()
        ->and(Storage::disk('local')->allFiles())->toBe([]);
})->with([
    'PDF' => [fn () => UploadedFile::fake()->create('foto.pdf', 100, 'application/pdf'), 'A foto deve ser uma imagem JPG, PNG ou WebP.'],
    'GIF' => [fn () => UploadedFile::fake()->image('foto.gif', 200, 200), 'A foto deve ser uma imagem JPG, PNG ou WebP.'],
    '2,1 MB' => [fn () => UploadedFile::fake()->image('foto.jpg', 500, 500)->size(2150), 'A foto deve ter no máximo 2 MB.'],
    '99 × 99 px' => [fn () => UploadedFile::fake()->image('foto.png', 99, 99), 'A foto deve ter de 100 a 5.000 pixels de largura e de altura.'],
    '5.001 px de largura' => [fn () => UploadedFile::fake()->image('foto.png', 5001, 200), 'A foto deve ter de 100 a 5.000 pixels de largura e de altura.'],
    'sem arquivo' => [fn () => null, 'Escolha uma foto.'],
]);

// T7.12, CA7.13 e RN19
test('grava a foto sem os dados EXIF de localização (T7.12)', function () {
    $original = jpegComExif(400, 400, localizacao: true);
    $caminho = tempnam(sys_get_temp_dir(), 'exif');
    file_put_contents($caminho, $original);
    // Confere que a foto de teste tem mesmo a localização.
    expect(exif_read_data($caminho)['GPSLatitudeRef'] ?? null)->toBe('S');
    unlink($caminho);

    enviarAvatar($this->user, UploadedFile::fake()->createWithContent('foto.jpg', $original))
        ->assertSessionHasNoErrors();

    $gravada = arquivoDoAvatar($this->user);
    expect($gravada)->not->toContain('Exif')
        ->and($gravada)->not->toContain('EXIF')
        ->and($gravada)->not->toContain("II*\0");
});

test('corrige a rotação da foto pela orientação da EXIF', function () {
    // 300 × 150, vermelho à esquerda e azul à direita. A orientação 6 pede
    // um giro de 90° no sentido horário: o vermelho fica em cima.
    enviarAvatar($this->user, UploadedFile::fake()->createWithContent('foto.jpg', jpegComExif(300, 150, orientacao: 6)))
        ->assertSessionHasNoErrors();

    $imagem = imagecreatefromstring(arquivoDoAvatar($this->user));
    $cor = fn (int $x, int $y) => imagecolorsforindex($imagem, (int) imagecolorat($imagem, $x, $y));

    expect($cor(128, 20)['red'])->toBeGreaterThan(200)
        ->and($cor(128, 20)['blue'])->toBeLessThan(60)
        ->and($cor(128, 235)['blue'])->toBeGreaterThan(200)
        ->and($cor(128, 235)['red'])->toBeLessThan(60);
});

// T7.13, CA7.10, CA7.15 e RN19
test('trocar e remover a foto apaga o arquivo anterior (T7.13)', function () {
    $outro = User::factory()->create();
    enviarAvatar($outro, UploadedFile::fake()->image('outro.png', 200, 200));
    $fotoDoOutro = $outro->refresh()->avatar;

    enviarAvatar($this->user, UploadedFile::fake()->image('primeira.jpg', 200, 200));
    $primeira = $this->user->refresh()->avatar;

    enviarAvatar($this->user, UploadedFile::fake()->image('segunda.png', 300, 300))
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Foto atualizada.']);
    $segunda = $this->user->refresh()->avatar;

    expect($segunda)->not->toBe($primeira);
    Storage::disk('local')->assertMissing($primeira);
    Storage::disk('local')->assertExists($segunda);

    $this->actingAs($this->user)
        ->delete(route('avatar.destroy'))
        ->assertRedirect(route('profile.edit'))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Foto removida.']);

    expect($this->user->refresh()->avatar)->toBeNull();
    Storage::disk('local')->assertMissing($segunda);
    Storage::disk('local')->assertExists($fotoDoOutro);
});

test('remover sem foto não dá erro', function () {
    $this->actingAs($this->user)
        ->delete(route('avatar.destroy'))
        ->assertRedirect(route('profile.edit'));

    expect($this->user->refresh()->avatar)->toBeNull();
});

// T7.14, CA7.14 e RN05
test('a foto só abre para o próprio usuário autenticado (T7.14)', function () {
    $this->get(route('avatar.show'))->assertRedirect(route('login'));

    $this->actingAs($this->user)->get(route('avatar.show'))->assertNotFound();

    // Fotos diferentes: a falsa é toda preta, a do outro usuário é colorida.
    $outro = User::factory()->create();
    enviarAvatar($outro, UploadedFile::fake()->createWithContent('outro.jpg', jpegComExif(200, 200)));
    enviarAvatar($this->user, UploadedFile::fake()->image('minha.jpg', 300, 300));

    $resposta = $this->actingAs($this->user)->get($this->user->refresh()->urlDoAvatar());

    $resposta->assertOk()
        ->assertHeader('Content-Type', 'image/webp')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($resposta->headers->get('Cache-Control'))->toContain('private')->toContain('max-age=86400')
        ->and($resposta->streamedContent())->toBe(arquivoDoAvatar($this->user))
        ->and($resposta->streamedContent())->not->toBe(arquivoDoAvatar($outro));
});

// T7.15, CA7.11 e RF26
test('todas as telas recebem o endereço da foto com a versão, ou nulo sem foto (T7.15)', function () {
    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('auth.user.avatar', null));

    enviarAvatar($this->user, UploadedFile::fake()->image('foto.jpg', 200, 200));
    $versao = pathinfo((string) $this->user->refresh()->avatar, PATHINFO_FILENAME);

    foreach (['dashboard', 'gastos.index', 'profile.edit'] as $rota) {
        $this->actingAs($this->user)
            ->get(route($rota))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('auth.user.avatar', "/settings/profile/avatar?v={$versao}"));
    }

    // Uma troca muda a versão: o cabeçalho busca a foto nova.
    enviarAvatar($this->user, UploadedFile::fake()->image('outra.png', 200, 200));
    $nova = pathinfo((string) $this->user->refresh()->avatar, PATHINFO_FILENAME);
    expect($nova)->not->toBe($versao);

    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('auth.user.avatar', "/settings/profile/avatar?v={$nova}"));
});

// T7.17 e RN19
test('se a transação falhar, a foto anterior fica no disco (T7.17)', function () {
    enviarAvatar($this->user, UploadedFile::fake()->image('primeira.jpg', 200, 200));
    $primeira = $this->user->refresh()->avatar;

    User::updating(function () {
        throw new RuntimeException('Falha simulada ao salvar.');
    });

    expect(fn () => app(AtualizarAvatar::class)->handle($this->user, UploadedFile::fake()->image('segunda.png', 300, 300)))
        ->toThrow(RuntimeException::class, 'Falha simulada ao salvar.');

    expect($this->user->fresh()->avatar)->toBe($primeira)
        ->and(Storage::disk('local')->allFiles("avatars/{$this->user->id}"))->toBe([$primeira]);
});
