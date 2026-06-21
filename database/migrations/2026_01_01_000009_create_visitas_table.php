<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Contador de visitas por página (requisito web 7).
        Schema::create('visitas', function (Blueprint $table) {
            $table->id();
            $table->string('pagina', 120)->unique();
            $table->unsignedBigInteger('contador')->default(0);
            $table->timestamp('actualizado_en')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visitas');
    }
};
