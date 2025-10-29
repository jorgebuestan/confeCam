<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class Ministerios2025Seeder extends Seeder
{

    public function run(): void
    {
        // IDs por nombre (evita hardcodear 57/10/76, etc.)
        $idPaisEcuador = 57; // Ecuador
        $idProvPichincha = 18; // Pichincha
        $idCantonQuito   = 179; // Quito


        // Catálogo de ministerios vigentes (ajusta si tu organización mantiene Cultura/Deporte/Turismo separados).
        $base = [
            'Ministerio de Gobierno',
            'Ministerio del Interior',
            'Ministerio de Economía y Finanzas',
            'Ministerio de Producción, Comercio Exterior e Inversiones',
            'Ministerio de Educación, Cultura y Deporte',
            'Ministerio de Salud Pública',
            'Ministerio de Agricultura, Ganadería y Pesca',
            'Ministerio de Energía',
            'Ministerio de la Mujer y Derechos Humanos',
            'Ministerio de Infraestructura y Transporte',
            'Ministerio de Ambiente y Agua',
            'Ministerio de Desarrollo Humano',
            'Ministerio de Relaciones Exteriores y Movilidad Humana',
            'Ministerio de Defensa Nacional',
        ];

        // Datos conocidos/estables (opcional): rellena aquí cuando confirmes fuentes oficiales.
        // Clave: nombre exactamente como en $base; valores: direccion, telefono, ruc, representante, telefono_representante
        $detalle = [
            'Ministerio de Gobierno' => [
                'direccion' => null,
                'telefono'  => null,
                'ruc'       => '1760000660001',
                'representante' => null,
                'telefono_representante' => null,
            ],
            
        ];

        $rows = [];
        $rucsUsados = [];
        foreach ($base as $nombre) {
            $d = $detalle[$nombre] ?? [];
            // Generar un RUC aleatorio único de 13 dígitos
            do {
                // Prefijo aleatorio de 10 dígitos (puedes ajustar el rango si quieres que empiecen por 17, etc.)
                $prefijo = str_pad(strval(random_int(1700000000, 1799999999)), 10, '0', STR_PAD_LEFT);
                $sufijo = str_pad(strval(random_int(1, 999)), 3, '0', STR_PAD_LEFT);
                $ruc = $prefijo . $sufijo;
            } while (in_array($ruc, $rucsUsados));
            $rucsUsados[] = $ruc;

            $rows[] = [
                'ruc'                        => $ruc,
                'entidad'                    => mb_strtoupper($nombre),
                'entidad_busqueda'           => mb_strtoupper($nombre),
                'id_tipo_entidad'            => 1,           // Pública
                'alcance'                    => 1,           // General
                'direccion'                  =>  '',
                'telefono'                   =>  '',
                'representante'              =>  '',
                'telefono_representante'     =>  '',
                'id_pais'                    => $idPaisEcuador,
                'id_provincia'               => $idProvPichincha,
                'id_canton'                  => $idCantonQuito,
                'estado'                     => 1,
                'created_at'                 => now(),
                'updated_at'                 => now(),
            ];
        }

        DB::table('entidades')->insert($rows);
    }
}
