<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Solo procede si existen ambas tablas
        if (!Schema::hasTable('solicitud_socios_archivos') || !Schema::hasTable('solicitudes_de_socios')) {
            return;
        }

        Schema::table('solicitud_socios_archivos', function (Blueprint $table) {
            try {
                $table->foreign('solicitud_id', 'solicitud_socios_archivos_solicitud_id_foreign')
                    ->references('id')->on('solicitudes_de_socios')
                    ->onDelete('cascade');
            } catch (\Throwable $e) {
                // Silencio si ya existe; comenta este bloque si prefieres que falle explícitamente
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('solicitud_socios_archivos')) {
            return;
        }

        Schema::table('solicitud_socios_archivos', function (Blueprint $table) {
            // Usa exactamente el mismo nombre de constraint que en up()
            try {
                $table->dropForeign('solicitud_socios_archivos_solicitud_id_foreign');
            } catch (\Throwable $e) {
                // Si en algún entorno el nombre difiere, podemos detectar y soltar por nombre dinámico
            }
        });
    }
};
