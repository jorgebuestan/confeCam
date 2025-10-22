<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('beneficios', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('negocio_id');
            $table->string('titulo');
            $table->text('descripcion')->nullable();
            $table->text('restricciones')->nullable();
            $table->string('imagen_url')->nullable();
            $table->boolean('aplica_a_todas')->default(false);
            $table->timestamp('fecha_inicio')->nullable();
            $table->timestamp('fecha_fin')->nullable();
            $table->boolean('activo')->default(true);
            $table->integer('stock_total')->nullable();
            $table->integer('limite_por_usuario')->nullable();
            $table->timestamps();

            $table->index(['negocio_id']);
            $table->index(['activo']);
            $table->index(['fecha_inicio', 'fecha_fin']);
            $table->foreign('negocio_id')->references('id')->on('negocios')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('beneficios');
    }
};