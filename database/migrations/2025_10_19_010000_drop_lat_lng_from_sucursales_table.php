<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $columnsToDrop = [];

        if (Schema::hasColumn('sucursales', 'lat')) {
            $columnsToDrop[] = 'lat';
        }

        if (Schema::hasColumn('sucursales', 'lng')) {
            $columnsToDrop[] = 'lng';
        }

        if ($columnsToDrop !== []) {
            Schema::table('sucursales', function (Blueprint $table) use ($columnsToDrop) {
                $table->dropColumn($columnsToDrop);
            });
        }
    }

    public function down(): void
    {
        Schema::table('sucursales', function (Blueprint $table) {
            if (! Schema::hasColumn('sucursales', 'lat')) {
                $table->decimal('lat', 10, 7)->nullable()->after('ciudad');
            }

            if (! Schema::hasColumn('sucursales', 'lng')) {
                $table->decimal('lng', 10, 7)->nullable()->after('lat');
            }
        });
    }
};
