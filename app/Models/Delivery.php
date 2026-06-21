<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Delivery extends Model
{
    protected $table = 'delivery';

    protected $fillable = [
        'pedido_id', 'repartidor_id', 'direccion', 'referencia',
        'latitud', 'longitud', 'telefono_contacto', 'nombre_receptor',
        'costo_envio', 'estado', 'asignado_en', 'entregado_en', 'motivo_fallo',
    ];

    protected function casts(): array
    {
        return [
            'costo_envio' => 'decimal:2',
            'asignado_en' => 'datetime',
            'entregado_en' => 'datetime',
        ];
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class);
    }

    public function repartidor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'repartidor_id');
    }
}
