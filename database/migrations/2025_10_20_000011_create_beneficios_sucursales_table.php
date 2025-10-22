<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('beneficios_sucursales', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('beneficio_id');
            $table->unsignedBigInteger('sucursal_id');
            $table->timestamps();

            $table->unique(['beneficio_id', 'sucursal_id'], 'uq_beneficio_sucursal');
            $table->index(['beneficio_id']);
            $table->index(['sucursal_id']);
            $table->foreign('beneficio_id')->references('id')->on('beneficios')->onDelete('cascade');
            $table->foreign('sucursal_id')->references('id')->on('sucursales')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('beneficios_sucursales');
    }
};