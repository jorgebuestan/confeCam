<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('camaras', function (Blueprint $table) {
            $table->string('tipo_institucion')->nullable()->after('razon_social');
            $table->string('numero_resolucion_acuerdo', 25)->nullable()->after('tipo_institucion');
            $table->string('ministerio_emisor_resolucion')->nullable()->after('numero_resolucion_acuerdo');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('camaras', function (Blueprint $table) {
            $table->dropColumn([
                'tipo_institucion',
                'numero_resolucion_acuerdo',
                'ministerio_emisor_resolucion',
            ]);
        });
    }
};
