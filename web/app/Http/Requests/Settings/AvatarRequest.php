<?php

namespace App\Http\Requests\Settings;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

/**
 * Foto de perfil (RN18): JPG, PNG ou WebP, até 2 MB e de 100 a 5.000 px.
 * O limite de pixels evita que um arquivo pequeno ocupe centenas de MB de
 * memória ao ser aberto.
 */
class AvatarRequest extends FormRequest
{
    public const TAMANHO_MAXIMO_KB = 2048;

    public const LADO_MINIMO = 100;

    public const LADO_MAXIMO = 5000;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'avatar' => [
                'required',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:'.self::TAMANHO_MAXIMO_KB,
                Rule::dimensions()
                    ->minWidth(self::LADO_MINIMO)->minHeight(self::LADO_MINIMO)
                    ->maxWidth(self::LADO_MAXIMO)->maxHeight(self::LADO_MAXIMO),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'avatar.required' => 'Escolha uma foto.',
            'avatar.uploaded' => 'Não foi possível enviar a foto. Tente uma imagem de até 2 MB.',
            'avatar.file' => 'Escolha uma foto.',
            'avatar.image' => 'A foto deve ser uma imagem JPG, PNG ou WebP.',
            'avatar.mimes' => 'A foto deve ser uma imagem JPG, PNG ou WebP.',
            'avatar.max' => 'A foto deve ter no máximo 2 MB.',
            'avatar.dimensions' => 'A foto deve ter de 100 a 5.000 pixels de largura e de altura.',
        ];
    }

    public function arquivo(): UploadedFile
    {
        /** @var UploadedFile */
        return $this->file('avatar');
    }
}
