<?php

namespace App\Http\Requests\Gastos;

use App\Models\Gasto;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros da listagem de gastos (RF05), recebidos pela URL:
 * ?inicio=aaaa-mm-dd&fim=aaaa-mm-dd&categoria=id. Todos são opcionais.
 */
class FiltrarGastosRequest extends FormRequest
{
    /**
     * Com filtro inválido, volta para a listagem sem filtros, com o erro.
     * Voltar para a URL anterior poderia repetir o filtro inválido.
     */
    protected $redirectRoute = 'gastos.index';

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
            'inicio' => ['nullable', 'date_format:Y-m-d'],
            // O período inclui as duas datas: início e fim iguais filtram um dia.
            'fim' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:inicio'],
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
            'inicio.date_format' => 'Informe uma data inicial válida.',
            'fim.date_format' => 'Informe uma data final válida.',
            'fim.after_or_equal' => 'A data final não pode ser anterior à data inicial.',
            'categoria.integer' => 'Escolha uma categoria válida.',
            'categoria.exists' => 'Escolha uma categoria válida.',
        ];
    }

    /**
     * Filtros validados, no formato que a Action FiltrarGastos recebe.
     *
     * @return array{inicio: ?string, fim: ?string, categoria_id: ?int}
     */
    public function filtros(): array
    {
        $categoria = $this->validated('categoria');

        return [
            'inicio' => $this->validated('inicio'),
            'fim' => $this->validated('fim'),
            'categoria_id' => $categoria === null ? null : (int) $categoria,
        ];
    }

    private function usuario(): User
    {
        /** @var User */
        return $this->user();
    }
}
