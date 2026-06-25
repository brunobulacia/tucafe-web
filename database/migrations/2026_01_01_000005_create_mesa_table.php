<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mesa', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('numero')->unique();
            $table->unsignedSmallInteger('capacidad')->default(4);
            $table->enum('estado', ['libre', 'ocupada', 'reservada'])->default('libre');
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mesa');
    }
};
