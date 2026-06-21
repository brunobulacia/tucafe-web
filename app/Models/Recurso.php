<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Recurso extends Model
{
    protected $table = 'recurso';
    public $timestamps = false;

    protected $fillable = ['clave', 'nombre', 'descripcion'];

    public function permisos(): HasMany
    {
        return $this->hasMany(Permiso::class);
    }
}
