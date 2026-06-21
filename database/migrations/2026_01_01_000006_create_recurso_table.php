<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Módulos navegables del sistema (matriz de acceso).
        Schema::create('recurso', function (Blueprint $table) {
            $table->id();
            $table->string('clave', 50)->unique();      // ej. 'usuarios', 'catalogo'
            $table->string('nombre', 100);              // etiqueta para el menú/dashboard
            $table->string('descripcion', 200)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recurso');
    }
};
