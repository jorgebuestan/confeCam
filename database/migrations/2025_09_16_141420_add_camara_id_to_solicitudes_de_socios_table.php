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
        Schema::table('solicitudes_de_socios', function (Blueprint $t) {
            $t->unsignedBigInteger('camara_id')->nullable()->after('id');
            $t->foreign('camara_id')->references('id')->on('camaras')->nullOnDelete();
            $t->index('camara_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('solicitudes_de_socios', function (Blueprint $t) {
            $t->dropForeign(['camara_id']);
            $t->dropColumn('camara_id');
        });
    }
};
