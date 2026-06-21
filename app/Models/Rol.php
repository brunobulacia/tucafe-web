<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rol extends Model
{
    public const PROPIETARIO = 1;
    public const VENDEDOR    = 2;
    public const CLIENTE     = 3;
    public const COCINERO    = 4;
    public const REPARTIDOR  = 5;

    protected $table = 'rol';
    public $timestamps = false;

    protected $fillable = ['nombre', 'descripcion'];

    public function usuarios(): HasMany
    {
        return $this->hasMany(Usuario::class);
    }

    public function permisos(): HasMany
    {
        return $this->hasMany(Permiso::class);
    }
}
