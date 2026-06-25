<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:120'],
            'descripcion' => ['nullable', 'string', 'max:300'],
            'precio' => ['required', 'numeric', 'min:0'],
            'disponible' => ['boolean'],
            // Archivo subido (multipart). Se procesa en el controlador.
            'imagen' => ['nullable', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:2048'],
            'categoria_id' => ['required', 'integer', Rule::exists('categoria', 'id')],
        ];
    }

    protected function prepareForValidation(): void
    {
        // En multipart/form-data los booleanos llegan como string ("true"/"1").
        if ($this->has('disponible')) {
            $this->merge([
                'disponible' => filter_var($this->input('disponible'), FILTER_VALIDATE_BOOL),
            ]);
        }
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre del producto es obligatorio.',
            'precio.required' => 'El precio es obligatorio.',
            'precio.numeric' => 'El precio debe ser un número.',
            'precio.min' => 'El precio no puede ser negativo.',
            'categoria_id.required' => 'Debe seleccionar una categoría.',
            'categoria_id.exists' => 'La categoría seleccionada no existe.',
            'imagen.mimetypes' => 'La imagen debe ser JPG, PNG o WEBP.',
            'imagen.max' => 'La imagen no puede superar los 2 MB.',
        ];
    }
}
