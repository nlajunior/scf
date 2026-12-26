<?php

namespace App\Http\Requests\Gastos;

use App\Models\Gasto;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validação da criação e da edição de gastos. Na edição, a rota traz o
 * gasto em {gasto}.
 */
class SalvarGastoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $gasto = $this->gasto();

        return $gasto
            ? $this->usuario()->can('update', $gasto)
            : $this->usuario()->can('create', Gasto::class);
    }

    /**
     * Aceita o valor no formato brasileiro, como "49,90" ou "1.234,56", e o
     * converte para o formato com ponto antes da validação. Sem vírgula, o
     * valor segue como veio: "49.90" continua "49.90".
     */
    protected function prepareForValidation(): void
    {
        $valor = $this->input('valor');

        if (! is_string($valor)) {
            return;
        }

        $valor = str_replace(['R$', ' ', "\u{00A0}"], '', $valor);

        if (str_contains($valor, ',')) {
            $valor = str_replace(['.', ','], ['', '.'], $valor);
        }

        $this->merge(['valor' => $valor]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'descricao' => ['required', 'string', 'min:3', 'max:255'],
            // Maior que zero, com até duas casas decimais (RN01) e no máximo
            // 99.999.999,99, o limite de decimal(10,2) (D06).
            'valor' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999.99'],
            // "today" segue o fuso da aplicação, America/Fortaleza (RN02, D02).
            'data' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            // Só categorias do próprio usuário (RN04, RN05).
            'categoria_id' => [
                'required',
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
            'descricao.required' => 'Informe a descrição do gasto.',
            'descricao.string' => 'A descrição deve ser um texto.',
            'descricao.min' => 'A descrição deve ter pelo menos :min caracteres.',
            'descricao.max' => 'A descrição deve ter no máximo :max caracteres.',
            'valor.required' => 'Informe o valor do gasto.',
            'valor.numeric' => 'Informe um valor numérico, como 49,90.',
            'valor.decimal' => 'O valor deve ter no máximo duas casas decimais.',
            'valor.gt' => 'O valor deve ser maior que zero.',
            'valor.max' => 'O valor deve ser de no máximo R$ 99.999.999,99.',
            'data.required' => 'Informe a data do gasto.',
            'data.date_format' => 'Informe uma data válida.',
            'data.before_or_equal' => 'A data do gasto não pode ser futura.',
            'categoria_id.required' => 'Escolha uma categoria.',
            'categoria_id.integer' => 'Escolha uma categoria válida.',
            'categoria_id.exists' => 'Escolha uma categoria válida.',
        ];
    }

    /**
     * Dados validados, no formato que as Actions de gasto recebem.
     *
     * @return array{categoria_id: int, descricao: string, valor: string, data: string}
     */
    public function dados(): array
    {
        return [
            'categoria_id' => (int) $this->validated('categoria_id'),
            'descricao' => (string) $this->validated('descricao'),
            'valor' => (string) $this->validated('valor'),
            'data' => (string) $this->validated('data'),
        ];
    }

    private function gasto(): ?Gasto
    {
        $gasto = $this->route('gasto');

        return $gasto instanceof Gasto ? $gasto : null;
    }

    private function usuario(): User
    {
        /** @var User */
        return $this->user();
    }
}
