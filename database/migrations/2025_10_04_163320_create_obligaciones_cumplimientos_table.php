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
            $table->unsignedBigInteger('id_asignacion');
            
            // Periodo cumplido (convención):
            //  - Única vez: 'U:YYYY-MM-DD' (fecha_presentacion)
            //  - Mensual:   'M:YYYY-MM'
            //  - Bimensual: 'B2:YYYY-MM' (mes de inicio del bimestre)
            //  - Trimestral:'Q:YYYY-Qx'
            //  - Semestral: 'S:YYYY-Sx'
            //  - Anual:     'A:YYYY'
            $table->string('periodo_key', 32);

            // Tipo de periodo (MEN/BIM/TRI/SEM/ANU/UNI)
            $table->string('periodo_tipo', 3);

            // Delimitadores del periodo (para cálculos de “próxima/vencida”)
             $table->date('periodo_inicio')->nullable();
             $table->date('periodo_fin')->nullable();

            // Estado calculado para el dashboard (pendiente | proxima | vencida | al_dia | cumplida)
             $table->string('estado_calc', 15)->default('pendiente');

             // Evidencia de la presentación (ruta del archivo) y fecha/hora real de subida
             $table->string('evidencia_path')->nullable();

            // Fuente (archivo_camara | archivo_socio | manual)
            $table->string('fuente', 20)->nullable();

            // Fecha en que se cumplió/presentó
            $table->date('fecha_cumplimiento');

            // Índice único por asignación + periodo
            $table->unique(['origen','id_asignacion','periodo_key'], 'uniq_oc_asign_periodo');


            $table->timestamps();

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('obligaciones_cumplimientos');
    }
};
