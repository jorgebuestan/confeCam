<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Camara;
use App\Models\User;

class ArchivoObligacionCamara extends Model
{
    use HasFactory;

    protected $table = 'archivos_obligaciones_camaras';

    protected $fillable = [
        'id_camara',
        'id_entidad',
        'id_establecimiento',
        'id_obligacion',
        'periodo_key',
        'periodo_tipo',
        'periodo_inicio',
        'periodo_fin',
        'ruta_archivo',
        'fecha_cumplimiento',
        'validado',
        'subido_por',
        'eliminado_por',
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
        return $this->belongsTo(Camara::class, 'id_camara');
    }
    public function subidoPorUser()
    {
        return $this->belongsTo(User::class, 'subido_por');
    }
    public function eliminadoPorUser()
    {
        return $this->belongsTo(User::class, 'eliminado_por');
    }
}
