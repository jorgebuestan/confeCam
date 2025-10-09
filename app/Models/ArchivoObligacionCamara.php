<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;

class ArchivoObligacionCamara extends Model
{
    use HasFactory;

    protected $table = 'archivos_obligaciones_camaras';

    protected $fillable = [
        'id_camara',
        'id_entidad',
        'id_establecimiento',
        'id_obligacion',
        // nuevos campos de período
        'periodo_key',
        'periodo_tipo',
        'periodo_inicio',
        'periodo_fin',
        // evidencia
        'ruta_archivo',
        'fecha_cumplimiento',
        // tracking
        'validado',
        'subido_por',
        'estado',
    ];

    protected $casts = [
        'periodo_inicio'     => 'date',
        'periodo_fin'        => 'date',
        'fecha_cumplimiento' => 'datetime',
        'validado'           => 'integer',
        'estado'             => 'integer',
    ];

    public function camara()
    {
        return $this->belongsTo(\App\Models\Camara::class, 'id_camara');
    }
}
