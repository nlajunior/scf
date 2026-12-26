<?php

namespace App\Models;

use App\Enums\StatusExportacao;
use Database\Factories\ExportacaoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property array{inicio: ?string, fim: ?string, categoria_id: ?int} $filtros
 * @property StatusExportacao $status
 * @property string|null $caminho
 * @property int|null $linhas
 * @property Carbon|null $concluida_em
 * @property Carbon|null $expira_em
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Table('exportacoes')]
#[Fillable(['filtros', 'status', 'caminho', 'linhas', 'concluida_em', 'expira_em'])]
class Exportacao extends Model
{
    /** @use HasFactory<ExportacaoFactory> */
    use HasFactory;

    /**
     * Por quanto tempo o arquivo fica disponível (RN12).
     */
    public const HORAS_DISPONIVEL = 24;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'filtros' => 'array',
            'status' => StatusExportacao::class,
            'linhas' => 'integer',
            'concluida_em' => 'datetime',
            'expira_em' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * O arquivo pode ser baixado: concluído e dentro das 24 horas (RN12),
     * mesmo que a limpeza agendada ainda não tenha passado.
     */
    public function disponivel(): bool
    {
        return $this->status === StatusExportacao::Concluida
            && $this->caminho !== null
            && $this->expira_em?->isFuture() === true;
    }
}
