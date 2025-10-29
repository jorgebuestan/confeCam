<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('archivos_obligaciones_camaras', function (Blueprint $t) {
            // Asegurar tipo correcto para subido_por (por si en algún entorno no es unsigned/nullable)
            if (Schema::hasColumn('archivos_obligaciones_camaras', 'subido_por')) {
                $t->unsignedBigInteger('subido_por')->nullable()->change();
            } else {
                $t->unsignedBigInteger('subido_por')->nullable()->after('validado');
            }

            // Nueva columna eliminado_por
            if (!Schema::hasColumn('archivos_obligaciones_camaras', 'eliminado_por')) {
                $t->unsignedBigInteger('eliminado_por')->nullable()->after('subido_por');
            }
        });

        // ---- Limpieza de datos huérfanos antes de crear FKs ----
        // Subido_por que no exista en users -> NULL
        DB::statement("
            UPDATE archivos_obligaciones_camaras aoc
            LEFT JOIN users u ON u.id = aoc.subido_por
            SET aoc.subido_por = NULL
            WHERE aoc.subido_por IS NOT NULL AND u.id IS NULL
        ");

        // Eliminado_por (recién creado): nada que limpiar, pero por simetría…
        DB::statement("
            UPDATE archivos_obligaciones_camaras aoc
            LEFT JOIN users u ON u.id = aoc.eliminado_por
            SET aoc.eliminado_por = NULL
            WHERE aoc.eliminado_por IS NOT NULL AND u.id IS NULL
        ");

        // ---- Agregar claves foráneas ----
        Schema::table('archivos_obligaciones_camaras', function (Blueprint $t) {
            // Nombres de constraints explícitos para fácil rollback
            $t->foreign('subido_por',    'aoc_subido_por_fk')->references('id')->on('users')->nullOnDelete();
            $t->foreign('eliminado_por', 'aoc_eliminado_por_fk')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('archivos_obligaciones_camaras', function (Blueprint $t) {
            // Quitar FKs si existen
            try {
                $t->dropForeign('aoc_subido_por_fk');
            } catch (\Throwable $e) {
            }
            try {
                $t->dropForeign('aoc_eliminado_por_fk');
            } catch (\Throwable $e) {
            }

            // Quitar columna eliminado_por
            if (Schema::hasColumn('archivos_obligaciones_camaras', 'eliminado_por')) {
                $t->dropColumn('eliminado_por');
            }
            // NO tocamos subido_por en down() para no perder datos
        });
    }
};
