<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sucursal_horarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sucursal_id')->constrained('sucursales')->cascadeOnDelete();
            $table->unsignedTinyInteger('dia_semana');
            $table->time('abre')->nullable();
            $table->time('cierra')->nullable();
            $table->boolean('cerrado')->default(false);
            $table->timestamps();

            $table->unique(['sucursal_id', 'dia_semana']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sucursal_horarios');
    }
};
