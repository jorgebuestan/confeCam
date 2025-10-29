<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TiposInstitucionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tipos = [
            ['nombreTipoInstitucion' => 'Cámara', 'estado' => true],
            ['nombreTipoInstitucion' => 'Fundación', 'estado' => true],
            ['nombreTipoInstitucion' => 'Comité', 'estado' => true],
            ['nombreTipoInstitucion' => 'Asociaciones', 'estado' => true],
            ['nombreTipoInstitucion' => 'Clubes', 'estado' => true],
            ['nombreTipoInstitucion' => 'Federaciones', 'estado' => true],
            ['nombreTipoInstitucion' => 'Confederaciones', 'estado' => true],
        ];

        DB::table('tipos_institucion')->insert($tipos);
    }
}