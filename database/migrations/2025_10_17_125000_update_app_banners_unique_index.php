<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('app_banners', function (Blueprint $table) {
            $table->dropForeign(['camara_id']);
            $table->dropUnique('app_banners_camara_id_orden_unique');
            $table->foreign('camara_id')
                ->references('id')
                ->on('camaras')
                ->cascadeOnDelete();
            $table->unique(['camara_id', 'orden', 'is_active'], 'app_banners_camara_id_orden_active_unique');
        });
    }

    public function down(): void
    {
        Schema::table('app_banners', function (Blueprint $table) {
            $table->dropForeign(['camara_id']);
            $table->dropUnique('app_banners_camara_id_orden_active_unique');
            $table->unique(['camara_id', 'orden']);
            $table->foreign('camara_id')
                ->references('id')
                ->on('camaras')
                ->cascadeOnDelete();
        });
    }
};
