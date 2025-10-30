<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TiposInstitucionSeeder extends Seeder
{

    public function run(): void
    {
        $tipos = [
            ['nombreTipoInstitucion' => 'CÁMARA', 'estado' => true],
            ['nombreTipoInstitucion' => 'FUNDACIÓN', 'estado' => true],
            ['nombreTipoInstitucion' => 'COMITÉ', 'estado' => true],
            ['nombreTipoInstitucion' => 'ASOCIACIONES', 'estado' => true],
            ['nombreTipoInstitucion' => 'CLUBES', 'estado' => true],
            ['nombreTipoInstitucion' => 'FEDERACIONES', 'estado' => true],
            ['nombreTipoInstitucion' => 'CONFEDERACIONES', 'estado' => true],
        ];

        DB::table('tipos_institucion')->insert($tipos);
    }
}