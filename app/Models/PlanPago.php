<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlanPago extends Model
{
    protected $table = 'plan_pago';

    protected $fillable = [
        'venta_id', 'total', 'numero_cuotas', 'monto_cuota', 'saldo', 'estado',
    ];

    protected function casts(): array
    {
        return [
            'total' => 'decimal:2',
            'monto_cuota' => 'decimal:2',
            'saldo' => 'decimal:2',
        ];
    }

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class);
    }

    public function cuotas(): HasMany
    {
        return $this->hasMany(Cuota::class);
    }
}
