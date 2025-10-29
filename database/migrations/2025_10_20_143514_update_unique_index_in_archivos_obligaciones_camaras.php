<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('archivos_obligaciones_camaras', function (Blueprint $table) {
            $table->dropUnique('aoc_camara_est_obl_periodo_unique');

            $table->unique(
                ['id_camara', 'id_establecimiento', 'id_entidad', 'id_obligacion', 'periodo_key'],
                'aoc_camara_est_ent_obl_periodo_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('archivos_obligaciones_camaras', function (Blueprint $table) {
            $table->dropUnique('aoc_camara_est_ent_obl_periodo_unique');

            $table->unique(
                ['id_camara', 'id_establecimiento', 'id_obligacion', 'periodo_key'],
                'aoc_camara_est_obl_periodo_unique'
            );
        });
    }
};
