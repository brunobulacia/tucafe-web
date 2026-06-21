<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pedido', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('usuario')->restrictOnDelete();
            $table->foreignId('vendedor_id')->nullable()->constrained('usuario')->nullOnDelete();
            $table->foreignId('mesa_id')->nullable()->constrained('mesa')->nullOnDelete();
            $table->enum('tipo_servicio', ['local', 'delivery'])->default('local');
            $table->enum('estado', [
                'pendiente', 'en_preparacion', 'listo', 'entregado', 'cancelado',
            ])->default('pendiente');
            $table->decimal('total', 10, 2)->default(0);
            $table->string('observacion', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pedido');
    }
};
