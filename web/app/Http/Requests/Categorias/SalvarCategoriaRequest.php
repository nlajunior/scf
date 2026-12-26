<?php

namespace App\Http\Requests\Categorias;

use App\Models\Categoria;
use App\Models\User;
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
        ];
    }

    /**
     * Dados validados, no formato que as Actions de categoria recebem.
     *
     * @return array{nome: string}
     */
    public function dados(): array
    {
        /** @var array{nome: string} */
        return $this->validated();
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
