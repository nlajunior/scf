<?php

namespace App\Http\Requests\Categorias;

use App\Models\Categoria;
use App\Models\User;
use App\Support\ValorDecimal;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validação da criação e da edição de categorias. Na edição, a rota traz a
 * categoria em {categoria}.
 */
class SalvarCategoriaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $categoria = $this->categoria();

        return $categoria
            ? $this->usuario()->can('update', $categoria)
            : $this->usuario()->can('create', Categoria::class);
    }

    /**
     * Aceita o limite no formato brasileiro, como "500,00". Campo vazio vira
     * nulo pelo middleware do Laravel: sem limite.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('limite_mensal')) {
            $this->merge(['limite_mensal' => ValorDecimal::normalizar($this->input('limite_mensal'))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nome' => [
                'required',
                'string',
                'min:2',
                'max:50',
                // A comparação segue a collation do banco: maiúsculas e
                // acentos não diferenciam nomes (RN06).
                Rule::unique('categorias', 'nome')
                    ->where('user_id', $this->usuario()->id)
                    ->ignore($this->categoria()),
            ],
            // Opcional; quando informado, maior que zero (RN09), com até duas
            // casas e dentro de decimal(10,2).
            'limite_mensal' => ['nullable', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999.99'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nome.required' => 'Informe o nome da categoria.',
            'nome.string' => 'O nome da categoria deve ser um texto.',
            'nome.min' => 'O nome da categoria deve ter pelo menos :min caracteres.',
            'nome.max' => 'O nome da categoria deve ter no máximo :max caracteres.',
            'nome.unique' => 'Você já tem uma categoria com esse nome.',
            'limite_mensal.numeric' => 'Informe um limite numérico, como 500,00.',
            'limite_mensal.decimal' => 'O limite deve ter no máximo duas casas decimais.',
            'limite_mensal.gt' => 'O limite deve ser maior que zero.',
            'limite_mensal.max' => 'O limite deve ser de no máximo R$ 99.999.999,99.',
        ];
    }

    /**
     * Dados validados, no formato que as Actions de categoria recebem.
     *
     * @return array{nome: string, limite_mensal: ?string}
     */
    public function dados(): array
    {
        $limite = $this->validated('limite_mensal');

        return [
            'nome' => (string) $this->validated('nome'),
            'limite_mensal' => $limite === null ? null : (string) $limite,
        ];
    }

    private function categoria(): ?Categoria
    {
        $categoria = $this->route('categoria');

        return $categoria instanceof Categoria ? $categoria : null;
    }

    private function usuario(): User
    {
        /** @var User */
        return $this->user();
    }
}
