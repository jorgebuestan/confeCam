<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('noticias_camaras')) {
            return;
        }

        Schema::create('noticias_camaras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('noticia_id')
                ->constrained('noticias')
                ->cascadeOnDelete();
            $table->foreignId('camara_id')
                ->constrained('camaras')
                ->cascadeOnDelete();
            $table->unsignedTinyInteger('estado')->default(1);
            $table->timestamps();

            $table->unique(['noticia_id', 'camara_id'], 'uq_noticia_camara');
            $table->index('camara_id');
            $table->index('noticia_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('noticias_camaras');
    }
};
