<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoriaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $cat = $this->route('categoria');
        $id = is_object($cat) ? $cat->id : $cat;

        return [
            'nombre' => ['required', 'string', 'max:80', Rule::unique('categoria', 'nombre')->ignore($id)],
            'descripcion' => ['nullable', 'string', 'max:200'],
            'activa' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre de la categoría es obligatorio.',
            'nombre.unique' => 'Ya existe una categoría con ese nombre.',
        ];
    }
}
