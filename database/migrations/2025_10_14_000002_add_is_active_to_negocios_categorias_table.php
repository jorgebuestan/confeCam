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
        if (! Schema::hasTable('negocios_categorias') || Schema::hasColumn('negocios_categorias', 'is_active')) {
            return;
        }

        Schema::table('negocios_categorias', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('icon');
        });

        // Aseguramos que los registros existentes queden activados por defecto.
        DB::table('negocios_categorias')->update(['is_active' => true]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('negocios_categorias') || ! Schema::hasColumn('negocios_categorias', 'is_active')) {
            return;
        }

        Schema::table('negocios_categorias', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }
};
