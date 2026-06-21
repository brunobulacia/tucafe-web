<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;

class Usuario extends Authenticatable implements JWTSubject
{
    use Notifiable;

    protected $table = 'usuario';

    protected $fillable = [
        'nombre', 'apellido', 'ci', 'telefono', 'correo',
        'password', 'rol_id', 'activo', 'ultimo_acceso',
    ];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'activo' => 'boolean',
            'ultimo_acceso' => 'datetime',
        ];
    }

    /* ---------------------------- JWT ---------------------------- */

    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims(): array
    {
        return ['rol_id' => $this->rol_id];
    }

    /* ------------------------- Relaciones ------------------------ */

    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class);
    }

    public function pedidosComoCliente(): HasMany
    {
        return $this->hasMany(Pedido::class, 'cliente_id');
    }

    public function pedidosComoVendedor(): HasMany
    {
        return $this->hasMany(Pedido::class, 'vendedor_id');
    }

    public function entregas(): HasMany
    {
        return $this->hasMany(Delivery::class, 'repartidor_id');
    }

    public function metodosPago(): HasMany
    {
        return $this->hasMany(MetodoPago::class, 'usuario_id');
    }

    /* --------------------------- Helpers ------------------------- */

    public function esRol(int|array $rolId): bool
    {
        return in_array($this->rol_id, (array) $rolId, true);
    }

    public function nombreCompleto(): string
    {
        return trim("{$this->nombre} {$this->apellido}");
    }
}
