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
        Schema::table('model_has_roles', function (Blueprint $t) {
            if (!Schema::hasColumn('model_has_roles', 'camara_id')) {
            $t->unsignedBigInteger('camara_id')->nullable()->after('role_id');
        }
        });

        Schema::table('model_has_permissions', function (Blueprint $t) {
            $t->unsignedBigInteger('camara_id')->nullable()->after('permission_id');
        });

        Schema::table('roles', function (Blueprint $t) {
            $t->unsignedBigInteger('camara_id')->nullable()->after('guard_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('model_has_roles', function (Blueprint $t) {
            $t->dropColumn('camara_id');
        });

        Schema::table('model_has_permissions', function (Blueprint $t) {
            $t->dropColumn('camara_id');
        });

        Schema::table('roles', function (Blueprint $t) {
            $t->dropColumn('camara_id');
        });
    }
};
