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
        if (! Schema::hasColumn('adherentes', 'password')) {
            Schema::table('adherentes', function (Blueprint $table) {
                $table->string('password')->nullable()->after('correo');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('adherentes', 'password')) {
            Schema::table('adherentes', function (Blueprint $table) {
                $table->dropColumn('password');
            });
        }
    }
};
