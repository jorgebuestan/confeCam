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
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('id_camara')->nullable()->after('id');
        });

         DB::statement('
            ALTER TABLE users
            ADD CONSTRAINT users_id_camara_fk
            FOREIGN KEY (id_camara) REFERENCES camaras(id)
            ON UPDATE CASCADE
            ON DELETE SET NULL
        ');


    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_id_camara_fk');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('id_camara');
        });
    }
};
