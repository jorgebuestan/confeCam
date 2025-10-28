<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('cupones', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('beneficio_id');
            $table->string('codigo')->nullable();
            $table->unsignedBigInteger('emitido_a_usuario_id')->nullable();
            $table->unsignedBigInteger('emitido_por_sucursal_id')->nullable();
            $table->unsignedTinyInteger('estado')->default(1);
            $table->timestamp('expira_en')->nullable();
            $table->timestamps();

            $table->index(['beneficio_id']);
            $table->unique('codigo', 'uq_cupon_codigo');
            $table->index(['estado']);
            $table->index(['expira_en']);
            $table->foreign('beneficio_id')->references('id')->on('beneficios')->onDelete('cascade');
            $table->foreign('emitido_por_sucursal_id')->references('id')->on('sucursales')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::dropIfExists('cupones');
    }
};
