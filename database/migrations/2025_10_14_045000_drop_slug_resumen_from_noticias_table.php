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
        if (! Schema::hasTable('noticias')) {
            return;
        }

        if (Schema::hasColumn('noticias', 'slug')) {
            Schema::table('noticias', function (Blueprint $table) {
                $table->dropUnique(['slug']);
                $table->dropColumn('slug');
            });
        }

        if (Schema::hasColumn('noticias', 'resumen')) {
            Schema::table('noticias', function (Blueprint $table) {
                $table->dropColumn('resumen');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('noticias')) {
            return;
        }

        if (! Schema::hasColumn('noticias', 'slug')) {
            Schema::table('noticias', function (Blueprint $table) {
                $table->string('slug')->nullable()->unique();
            });
        }

        if (! Schema::hasColumn('noticias', 'resumen')) {
            Schema::table('noticias', function (Blueprint $table) {
                $table->text('resumen')->nullable();
            });
        }
    }
};
