<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cronograma de cuotas de un plan de pago (CU7).
        Schema::create('cuota', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_pago_id')->constrained('plan_pago')->cascadeOnDelete();
            $table->unsignedSmallInteger('numero');       // 1, 2, 3...
            $table->decimal('monto', 10, 2);
            $table->date('fecha_vencimiento');
            $table->enum('estado', ['pendiente', 'pagada', 'vencida'])->default('pendiente');
            $table->timestamp('pagada_en')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cuota');
    }
};
