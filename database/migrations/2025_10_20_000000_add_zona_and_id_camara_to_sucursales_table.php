<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('sucursales', function (Blueprint $table) {
            if (! Schema::hasColumn('sucursales', 'zona')) {
                $table->string('zona', 255)->nullable()->after('ciudad');
            }

            if (! Schema::hasColumn('sucursales', 'id_camara')) {
                $table->foreignId('id_camara')
                    ->nullable()
                    ->after('zona')
                    ->constrained('camaras')
                    ->nullOnDelete();
            }
        });

        if (Schema::hasColumn('sucursales', 'id_camara') && Schema::hasColumn('sucursales', 'zona')) {
            $camaraUnoExiste = DB::table('camaras')->where('id', 1)->exists();

            if ($camaraUnoExiste) {
                DB::table('sucursales')
                    ->whereNull('id_camara')
                    ->update(['id_camara' => 1]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('sucursales', function (Blueprint $table) {
            if (Schema::hasColumn('sucursales', 'id_camara')) {
                $table->dropForeign(['id_camara']);
                $table->dropColumn('id_camara');
            }

            if (Schema::hasColumn('sucursales', 'zona')) {
                $table->dropColumn('zona');
            }
        });
    }
};
