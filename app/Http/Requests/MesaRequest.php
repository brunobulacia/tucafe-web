<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MesaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $mesa = $this->route('mesa');
        $id = is_object($mesa) ? $mesa->id : $mesa;

        return [
            'numero' => ['required', 'integer', 'min:1', Rule::unique('mesa', 'numero')->ignore($id)],
            'capacidad' => ['required', 'integer', 'min:1', 'max:50'],
            'estado' => ['sometimes', Rule::in(['libre', 'ocupada', 'reservada'])],
        ];
    }

    public function messages(): array
    {
        return [
            'numero.required' => 'El número de mesa es obligatorio.',
            'numero.unique' => 'Ya existe una mesa con ese número.',
            'capacidad.required' => 'La capacidad es obligatoria.',
        ];
    }
}
