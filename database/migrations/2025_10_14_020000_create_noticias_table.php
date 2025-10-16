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
        if (Schema::hasTable('noticias')) {
            return;
        }

        Schema::create('noticias', function (Blueprint $table) {
            $table->id();
            $table->string('titulo');
            $table->longText('contenido')->nullable();
            $table->text('imagen_url')->nullable();
            $table->boolean('es_general')->default(true);
            $table->unsignedTinyInteger('estado')->default(1);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index('estado');
            $table->index('published_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('noticias');
    }
};
