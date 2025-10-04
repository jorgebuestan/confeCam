<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('obligaciones_cumplimientos', function (Blueprint $table) {
            $table->bigIncrements('id');

            // De dónde proviene la asignación de la obligación
            // 'camara' => camaras_obligaciones.id
            // 'socio'  => socios_obligaciones.id
            $table->enum('origen', ['camara', 'socio']);

            // ID del registro en la tabla de origen (camaras_obligaciones.id o socios_obligaciones.id)
            $table->unsignedBigInteger('asign_id');

            // Periodo cumplido (convención):
            //  - Única vez: 'U:YYYY-MM-DD' (fecha_presentacion)
            //  - Mensual:   'M:YYYY-MM'
            //  - Bimensual: 'B2:YYYY-MM' (mes de inicio del bimestre)
            //  - Trimestral:'Q:YYYY-Qx'
            //  - Semestral: 'S:YYYY-Sx'
            //  - Anual:     'A:YYYY'
            $table->string('periodo', 32);

            // Fecha en que se cumplió/presentó
            $table->date('fecha_cumplimiento');

            // Archivos u observaciones (opcionales)
            $table->string('archivo')->nullable();
            $table->text('observacion')->nullable();

            $table->timestamps();

            // Un cumplimiento por (origen, asign_id, periodo)
            $table->unique(['origen', 'asign_id', 'periodo'], 'uniq_cumplimiento');

            // Índices útiles
            $table->index(['origen', 'asign_id'], 'idx_origen_asign');
            $table->index('periodo', 'idx_periodo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('obligaciones_cumplimientos');
    }
};
