<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detalle_pedido', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_id')->constrained('pedido')->cascadeOnDelete();
            $table->foreignId('producto_id')->constrained('producto')->restrictOnDelete();
            $table->unsignedSmallInteger('cantidad');
            $table->decimal('precio_unitario', 10, 2);   // precio congelado al momento del pedido
            $table->decimal('subtotal', 10, 2);
            $table->string('observacion', 200)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detalle_pedido');
    }
};
