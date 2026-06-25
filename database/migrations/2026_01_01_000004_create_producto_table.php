<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('producto', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 120);
            $table->string('descripcion', 300)->nullable();
            $table->decimal('precio', 10, 2);
            $table->boolean('disponible')->default(true);
            $table->string('imagen', 200)->nullable();
            $table->foreignId('categoria_id')->constrained('categoria')->restrictOnDelete();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('producto');
    }
};
