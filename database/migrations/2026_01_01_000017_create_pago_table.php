<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pago concreto recibido (único o de una cuota). Confirmado por PagoFácil.
        Schema::create('pago', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venta_id')->constrained('venta')->cascadeOnDelete();
            $table->foreignId('cuota_id')->nullable()->constrained('cuota')->nullOnDelete();
            $table->foreignId('metodo_pago_id')->nullable()->constrained('metodo_pago')->nullOnDelete();
            $table->decimal('monto', 10, 2);
            $table->enum('estado', ['pendiente', 'confirmado', 'rechazado'])->default('pendiente');
            $table->string('referencia_externa', 120)->nullable();  // id de transacción PagoFácil
            $table->timestamp('fecha')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pago');
    }
};
