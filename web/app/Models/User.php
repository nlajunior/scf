<?php

namespace App\Models;

use App\Notifications\RedefinirSenha;
use App\Notifications\VerificarEmail;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $avatar
 * @property string $password
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Link de verificação em português, pela fila de e-mails (RF18).
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerificarEmail);
    }

    /**
     * Envia o link de recuperação pela fila, em português (RF10).
     *
     * @param  string  $token
     */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new RedefinirSenha($token));
    }

    /**
     * Endereço da foto de perfil, ou nulo sem foto. O nome do arquivo vai
     * como versão: muda a cada troca, e o navegador busca a foto nova.
     */
    public function urlDoAvatar(): ?string
    {
        if ($this->avatar === null) {
            return null;
        }

        return route('avatar.show', ['v' => pathinfo($this->avatar, PATHINFO_FILENAME)], absolute: false);
    }

    /**
     * @return HasMany<Categoria, $this>
     */
    public function categorias(): HasMany
    {
        return $this->hasMany(Categoria::class);
    }

    /**
     * @return HasMany<Gasto, $this>
     */
    public function gastos(): HasMany
    {
        return $this->hasMany(Gasto::class);
    }

    /**
     * @return HasMany<Exportacao, $this>
     */
    public function exportacoes(): HasMany
    {
        return $this->hasMany(Exportacao::class);
    }
}
