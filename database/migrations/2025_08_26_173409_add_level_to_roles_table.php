<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $t) {
            // UnsignedTinyInteger alcanza de sobra (0–255)
            $t->unsignedTinyInteger('level')
                ->default(100) // por defecto: bajo privilegio
                ->index()
                ->comment('Menor número = mayor privilegio');
        });
        // Asignar niveles a roles existentes
        DB::table('roles')->where('name', 'Superadministrador')->update(['level' => 0]);
        DB::table('roles')->where('name', 'Administrador')->update(['level' => 5]);
        DB::table('roles')->where('name', 'Operador')->update(['level' => 10]);
        DB::table('roles')->where('name', 'Consultor')->update(['level' => 15]);
        DB::table('roles')->where('name', 'Rol de prueba')->update(['level' => 20]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('roles', function (Blueprint $t) {
            $t->dropColumn('level');
        });
    }
};
