<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('sucursal_horarios', function (Blueprint $table) {
            if (Schema::hasColumn('sucursal_horarios', 'turno2_abre')) {
                $table->dropColumn('turno2_abre');
            }

            if (Schema::hasColumn('sucursal_horarios', 'turno2_cierra')) {
                $table->dropColumn('turno2_cierra');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sucursal_horarios', function (Blueprint $table) {
            if (! Schema::hasColumn('sucursal_horarios', 'turno2_abre')) {
                $table->time('turno2_abre')->nullable();
            }

            if (! Schema::hasColumn('sucursal_horarios', 'turno2_cierra')) {
                $table->time('turno2_cierra')->nullable();
            }
        });
    }
};
