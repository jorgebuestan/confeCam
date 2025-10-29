<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('archivos_obligaciones_socios', function (Blueprint $table) {
            // ---- Campos de período (mismos que en cámaras) ----
            $table->string('periodo_key', 32)->nullable()->after('id_obligacion'); // p.ej. M:2025-10, U:UNICA
            $table->string('periodo_tipo', 3)->nullable()->after('periodo_key');   // MEN|BIM|TRI|SEM|ANU|UNI
            $table->date('periodo_inicio')->nullable()->after('periodo_tipo');
            $table->date('periodo_fin')->nullable()->after('periodo_inicio');

            // ---- Fecha de cumplimiento (cuando se sube el archivo) ----
            $table->timestamp('fecha_cumplimiento')->nullable()->after('ruta_archivo');

            // ---- Tracking de eliminación lógica ----
            $table->unsignedBigInteger('eliminado_por')->nullable()->after('subido_por');
        });

        // FKs (separados para no fallar si ya existen)
        Schema::table('archivos_obligaciones_socios', function (Blueprint $table) {
            $table->foreign('subido_por', 'aos_subido_por_fk')
                ->references('id')->on('users')->nullOnDelete();
            $table->foreign('eliminado_por', 'aos_eliminado_por_fk')
                ->references('id')->on('users')->nullOnDelete();
        });

        // ---- Índice único nuevo: incluye periodo_key ----
        Schema::table('archivos_obligaciones_socios', function (Blueprint $table) {
            $table->dropUnique('unique_archivos_socios');

            $table->unique(
                ['id_socio', 'id_establecimiento', 'id_entidad', 'id_obligacion', 'periodo_key'],
                'aos_socio_est_ent_obl_periodo_unique'
            );
        });
    }

    public function down(): void
    {
        // Revertir índice unique primero
        Schema::table('archivos_obligaciones_socios', function (Blueprint $table) {
            $table->dropUnique('aos_socio_est_ent_obl_periodo_unique');

            // Restaurar unique anterior (sin periodo_key)
            $table->unique(
                ['id_socio', 'id_establecimiento', 'id_entidad', 'id_obligacion'],
                'unique_archivos_socios'
            );
        });

        // Quitar FKs antes de eliminar columnas
        Schema::table('archivos_obligaciones_socios', function (Blueprint $table) {
            // Solo si existen (algunos motores requieren try/catch; Schema lo maneja bien)
            $table->dropForeign('aos_subido_por_fk');
            $table->dropForeign('aos_eliminado_por_fk');
        });

        Schema::table('archivos_obligaciones_socios', function (Blueprint $table) {
            $table->dropColumn(['periodo_key', 'periodo_tipo', 'periodo_inicio', 'periodo_fin']);
            $table->dropColumn(['fecha_cumplimiento', 'eliminado_por']);
        });
    }
};
