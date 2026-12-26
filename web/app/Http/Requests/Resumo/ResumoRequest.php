<?php

namespace App\Http\Requests\Resumo;

use App\Models\Gasto;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Mês do resumo, recebido pela URL: ?mes=aaaa-mm. Sem ele, vale o mês atual
 * no fuso da aplicação (RF11).
 */
class ResumoRequest extends FormRequest
{
    /**
     * Com mês inválido, volta para o resumo do mês atual, com o erro.
     */
    protected $redirectRoute = 'resumo.index';

    public function authorize(): bool
    {
        /** @var User $user */
        $user = $this->user();

        return $user->can('viewAny', Gasto::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'mes' => ['nullable', 'date_format:Y-m'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'mes.date_format' => 'Escolha um mês válido.',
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
}
