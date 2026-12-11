<?php

namespace App\Http\Requests\Panel;

use Illuminate\Foundation\Http\FormRequest;

class TipoPredioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'descripcion' => ['required', 'string', 'max:100', 'unique:tipo_predios,descripcion'],
        ];
    }

    public function messages(): array
    {
        return [
            'descripcion.required' => 'Escribe el nombre del tipo de predio.',
            'descripcion.unique' => 'Ya existe un tipo de predio con ese nombre.',
        ];
    }
}