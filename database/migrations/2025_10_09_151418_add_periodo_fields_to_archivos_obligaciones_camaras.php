<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('archivos_obligaciones_camaras', function (Blueprint $table) {
            // Nuevos campos de período
            $table->string('periodo_key', 32)->nullable()->after('id_obligacion');  // p.ej. M:2025-10, U:UNICA
            $table->string('periodo_tipo', 3)->nullable()->after('periodo_key');    // MEN|BIM|TRI|SEM|ANU|UNI
            $table->date('periodo_inicio')->nullable()->after('periodo_tipo');
            $table->date('periodo_fin')->nullable()->after('periodo_inicio');

            // Evidencia y tracking por período
            $table->timestamp('fecha_cumplimiento')->nullable()->after('ruta_archivo'); // cuándo se subió
        });

        // Backfill: filas existentes => “ÚNICA VEZ” (no rompemos nada)
        // Usamos created_at como referencia de inicio, si existe; si no, hoy.
        DB::table('archivos_obligaciones_camaras')
            ->whereNull('periodo_key')
            ->update([
                'periodo_key'   => DB::raw("COALESCE(periodo_key, 'U:UNICA')"),
                'periodo_tipo'  => DB::raw("COALESCE(periodo_tipo, 'UNI')"),
                'periodo_inicio' => DB::raw("COALESCE(periodo_inicio, DATE(COALESCE(created_at, NOW())))"),
                'periodo_fin'   => DB::raw("COALESCE(periodo_fin, DATE(COALESCE(created_at, NOW())))"),
            ]);

        // Índices (la combinación por período debe ser única)
        Schema::table('archivos_obligaciones_camaras', function (Blueprint $table) {
            $table->unique(
                ['id_camara', 'id_establecimiento', 'id_obligacion', 'periodo_key'],
                'aoc_camara_est_obl_periodo_unique'
            );

            $table->index(['id_camara', 'id_establecimiento', 'id_obligacion'], 'aoc_triple_idx');
            $table->index('periodo_key', 'aoc_periodo_key_idx');
        });
    }

    public function down(): void
    {
        // Quita índices antes de columnas
        Schema::table('archivos_obligaciones_camaras', function (Blueprint $table) {
            $table->dropUnique('aoc_camara_est_obl_periodo_unique');
            $table->dropIndex('aoc_triple_idx');
            $table->dropIndex('aoc_periodo_key_idx');
        });

        Schema::table('archivos_obligaciones_camaras', function (Blueprint $table) {
            $table->dropColumn(['periodo_key', 'periodo_tipo', 'periodo_inicio', 'periodo_fin', 'fecha_cumplimiento']);
        });
    }
};
