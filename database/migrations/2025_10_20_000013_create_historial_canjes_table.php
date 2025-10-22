<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('historial_canjes', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('beneficio_id');
            $table->unsignedBigInteger('sucursal_id');
            $table->string('codigo_id')->nullable();
            $table->timestamp('canjeado_en')->useCurrent();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['beneficio_id']);
            $table->index(['sucursal_id', 'canjeado_en']);
            $table->foreign('beneficio_id')->references('id')->on('beneficios')->onDelete('cascade');
            $table->foreign('sucursal_id')->references('id')->on('sucursales')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('historial_canjes');
    }
};