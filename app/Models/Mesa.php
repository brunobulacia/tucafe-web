<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Mesa extends Model
{
    use SoftDeletes;

    protected $table = 'mesa';
    public $timestamps = false;

    protected $fillable = ['numero', 'capacidad', 'estado'];

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class);
    }
}
