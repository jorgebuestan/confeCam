<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ObligacionesCumplimiento extends Model
{
    use HasFactory;

    protected $table = 'obligaciones_cumplimientos';

    protected $fillable = [
        'origen',            // 'camara' | 'socio'
        'id_asignacion',     // FK a camaras_obligaciones.id | socios_obligaciones.id
        'periodo_key',       // p.ej. M:2025-10, S:2025-H1, U:UNICA
        'periodo_tipo',      // MEN|BIM|TRI|SEM|ANU|UNI
        'periodo_inicio',    // date
        'periodo_fin',       // date
        'estado_calc',       // pendiente | proxima | vencida | al_dia | cumplida
        'evidencia_path',    // ruta al archivo (opcional)
        'fuente',            // archivo_camara | archivo_socio | manual
        'fecha_cumplimiento' // datetime real de subida / presentación
    ];

    protected $casts = [
        'periodo_inicio'     => 'date',
        'periodo_fin'        => 'date',
        'fecha_cumplimiento' => 'datetime',
    ];
}
