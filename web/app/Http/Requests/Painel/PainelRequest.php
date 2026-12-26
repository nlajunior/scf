<?php

namespace App\Http\Requests\Painel;

use App\Models\Gasto;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros do painel, recebidos pela URL: ?mes=aaaa-mm&categoria=id (RF24,
 * D13). Sem mês, vale o mês atual no fuso da aplicação (RF22).
 */
class PainelRequest extends FormRequest
{
    /**
     * Com filtro inválido, volta ao painel do mês atual, com o erro.
     */
    protected $redirectRoute = 'dashboard';

    public function authorize(): bool
    {
        return $this->usuario()->can('viewAny', Gasto::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'mes' => ['nullable', 'date_format:Y-m'],
            // Só categorias do próprio usuário (RN05).
            'categoria' => [
                'nullable',
                'integer',
                Rule::exists('categorias', 'id')->where('user_id', $this->usuario()->id),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'mes.date_format' => 'Escolha um mês válido.',
            'categoria.integer' => 'Escolha uma categoria válida.',
            'categoria.exists' => 'Escolha uma categoria válida.',
        ];
    }

    /**
     * Primeiro dia do mês escolhido.
     */
    public function mes(): CarbonImmutable
    {
        $mes = $this->validated('mes');

        return $mes === null
            ? CarbonImmutable::today()->startOfMonth()
            : CarbonImmutable::createFromFormat('!Y-m', $mes)->startOfMonth();
    }

    public function categoriaId(): ?int
    {
        $categoria = $this->validated('categoria');

        return $categoria === null ? null : (int) $categoria;
    }

    private function usuario(): User
    {
        /** @var User */
        return $this->user();
    }
}
