<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('camaras_socios', function (Blueprint $table) {
            $table->date('fecha_ingreso_solicitud')->nullable()->after('id_socio');
        });
    }

    public function down(): void
    {
        Schema::table('camaras_socios', function (Blueprint $table) {
            $table->dropColumn('fecha_ingreso_solicitud');
        });
    }
};
