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
        Schema::create('solicitudes_de_socios', function (Blueprint $t) {
            $t->id();
            $t->date('fecha_ingreso')->nullable();  // Fecha explícita del formulario (además de created_at)
            $t->unsignedBigInteger('id_tipo_personeria');       // <select name="tipo_personeria">
            $t->unsignedBigInteger('id_tipo_identificacion')->nullable(); // <select name="tipo_identificacion">
            $t->string('identificacion', 20);          // viene de identificacion ó identificacion_sin_ruc
            $t->string('razon_social', 255)->nullable();        // persona jurídica
            $t->string('nombre_persona', 255)->nullable();      // persona natural (tu campo razon_social_nombre)
            $t->string('correo', 255)->nullable();
            $t->string('telefono', 50)->nullable();
            $t->unsignedBigInteger('pais_id')->nullable();
            $t->unsignedBigInteger('provincia_id')->nullable();
            $t->unsignedBigInteger('canton_id')->nullable();
            $t->unsignedBigInteger('parroquia_id')->nullable();
            $t->string('direccion', 255)->nullable();
            $t->string('cedula_representante', 20)->nullable();
            $t->string('nombre_representante', 150)->nullable();
            $t->string('apellido_representante', 150)->nullable();
            $t->unsignedBigInteger('id_estado_formulario')->default(1); // 1=En Proceso
            $t->unsignedBigInteger('socio_id')->nullable();      // socio creado al aprobar
            $t->timestamp('aprobado_at')->nullable();
            $t->timestamp('rechazado_at')->nullable();
            $t->string('motivo_rechazo', 500)->nullable();
            $t->timestamps();

            // FKs:
            $t->foreign('id_tipo_personeria')->references('id')->on('tipo_personeria');
            $t->foreign('id_tipo_identificacion')->references('id')->on('tipo_identificacion');
            $t->foreign('pais_id')->references('id')->on('paises');
            $t->foreign('provincia_id')->references('id')->on('provincias');
            $t->foreign('canton_id')->references('id')->on('cantones');
            $t->foreign('parroquia_id')->references('id')->on('parroquias');
            $t->foreign('id_estado_formulario')->references('id')->on('estados_formulario_socio');
            $t->foreign('socio_id')->references('id')->on('socios');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('solicitudes_de_socios');
    }
};
