<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Métodos de pago por usuario (PCI-safe: nunca el PAN completo).
        Schema::create('metodo_pago', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('usuario')->cascadeOnDelete();
            $table->enum('tipo', ['tarjeta', 'qr', 'billetera']);
            $table->string('etiqueta', 60)->nullable();      // ej. "Visa personal"
            $table->string('ultimos4', 4)->nullable();
            $table->string('token_externo', 120)->nullable(); // token de la pasarela
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('metodo_pago');
    }
};
