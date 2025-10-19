<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('app_banners', function (Blueprint $table) {
            $table->id();
            $table->string('titulo');
            $table->string('imagen_url', 2048);
            $table->unsignedTinyInteger('orden')->default(1);
            $table->boolean('is_active')->default(true);
            $table->foreignId('camara_id')->constrained('camaras')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['camara_id', 'orden']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_banners');
    }
};
