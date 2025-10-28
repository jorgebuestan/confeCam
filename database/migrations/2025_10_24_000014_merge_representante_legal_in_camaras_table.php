<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('camaras', function (Blueprint $table) {
            $table->string('representante_legal')->after('cedula_representante_legal')->nullable();
        });

        DB::statement("
            UPDATE camaras
            SET representante_legal = TRIM(CONCAT_WS(' ', NULLIF(nombres_representante_legal, ''), NULLIF(apellidos_representante_legal, '')))
        ");

        Schema::table('camaras', function (Blueprint $table) {
            $table->dropColumn(['nombres_representante_legal', 'apellidos_representante_legal']);
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('camaras', function (Blueprint $table) {
            $table->text('nombres_representante_legal')->nullable();
            $table->text('apellidos_representante_legal')->nullable();
        });

        DB::statement("
            UPDATE camaras
            SET
                nombres_representante_legal = representante_legal,
                apellidos_representante_legal = NULL
        ");

        Schema::table('camaras', function (Blueprint $table) {
            $table->dropColumn('representante_legal');
        });

    }
};
