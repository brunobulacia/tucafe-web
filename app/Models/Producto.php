<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Producto extends Model
{
    use SoftDeletes;

    protected $table = 'producto';
    public $timestamps = false;

    protected $fillable = [
        'nombre', 'descripcion', 'precio', 'disponible', 'imagen', 'categoria_id',
    ];

    /** Expone la URL absoluta de la imagen en cada serialización JSON. */
    protected $appends = ['imagen_url'];

    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'disponible' => 'boolean',
        ];
    }

    /**
     * URL absoluta de la imagen del producto.
     *
     * Usa asset() (basado en APP_URL) para que la ruta sea correcta sin importar
     * el dominio o subcarpeta donde se despliegue. El frontend nunca arma rutas.
     */
    public function getImagenUrlAttribute(): ?string
    {
        return $this->imagen ? asset('images/productos/'.$this->imagen) : null;
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetallePedido::class);
    }
}
