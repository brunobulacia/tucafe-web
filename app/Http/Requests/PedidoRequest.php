<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PedidoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $esDelivery = $this->input('tipo_servicio') === 'delivery';

        return [
            'cliente_id' => ['nullable', 'integer', Rule::exists('usuario', 'id')],
            'tipo_servicio' => ['required', Rule::in(['local', 'delivery'])],
            'observacion' => ['nullable', 'string', 'max:255'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.producto_id' => ['required', 'integer', Rule::exists('producto', 'id')],
            'items.*.cantidad' => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.observacion' => ['nullable', 'string', 'max:200'],

            // Local
            'mesa_id' => [Rule::requiredIf(! $esDelivery), 'nullable', 'integer', Rule::exists('mesa', 'id')],

            // Delivery
            'delivery' => [Rule::requiredIf($esDelivery), 'array'],
            'delivery.direccion' => [Rule::requiredIf($esDelivery), 'string', 'max:200'],
            'delivery.referencia' => ['nullable', 'string', 'max:200'],
            'delivery.telefono_contacto' => [Rule::requiredIf($esDelivery), 'string', 'max:20'],
            'delivery.nombre_receptor' => ['nullable', 'string', 'max:120'],
            'delivery.costo_envio' => ['nullable', 'numeric', 'min:0'],
            'delivery.latitud' => ['nullable', 'numeric'],
            'delivery.longitud' => ['nullable', 'numeric'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'El pedido debe tener al menos un producto.',
            'items.min' => 'El pedido debe tener al menos un producto.',
            'items.*.producto_id.exists' => 'Uno de los productos no existe.',
            'items.*.cantidad.min' => 'La cantidad mínima es 1.',
            'mesa_id.required' => 'Debe seleccionar una mesa para servicio local.',
            'mesa_id.exists' => 'La mesa seleccionada no existe.',
            'delivery.direccion.required' => 'La dirección de entrega es obligatoria.',
            'delivery.telefono_contacto.required' => 'El teléfono de contacto es obligatorio.',
        ];
    }
}
