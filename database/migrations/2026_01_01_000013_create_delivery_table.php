<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Envío a domicilio (datos de entrega directos en la tabla).
        Schema::create('delivery', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_id')->constrained('pedido')->cascadeOnDelete();
            $table->foreignId('repartidor_id')->nullable()->constrained('usuario')->nullOnDelete();
            $table->string('direccion', 200);
            $table->string('referencia', 200)->nullable();
            $table->decimal('latitud', 10, 7)->nullable();
            $table->decimal('longitud', 10, 7)->nullable();
            $table->string('telefono_contacto', 20);
            $table->string('nombre_receptor', 120)->nullable();
            $table->decimal('costo_envio', 10, 2)->default(0);
            $table->enum('estado', [
                'pendiente', 'asignado', 'en_camino', 'entregado', 'fallido', 'cancelado',
            ])->default('pendiente');
            $table->timestamp('asignado_en')->nullable();
            $table->timestamp('entregado_en')->nullable();
            $table->string('motivo_fallo', 200)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery');
    }
};
