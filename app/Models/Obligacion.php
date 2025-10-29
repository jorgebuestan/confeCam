<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use App\Traits\LogsActivity;

class Obligacion extends Model
{
    use HasFactory, LogsActivity;
    protected $table = 'obligaciones';
    protected $fillable = [
        'obligacion',
        'obligacion_busqueda',
        'id_tiempo_presentacion',
        'id_tipo_presentacion',
        'fecha_inicio',
        'fecha_vencimiento',
        'fecha_presentacion',
        'estado'
    ];

    public function tiempo_presentacion()
    {
        return $this->belongsTo(TiempoPresentacion::class, 'id_tiempo_presentacion', 'id');
    }

    public function tipo_presentacion()
    {
        return $this->belongsTo(TipoPresentacion::class, 'id_tipo_presentacion', 'id');
    }

    public function scopeActivas($q)
    {
        return $q->where('estado', 1);
    }

    public function enUso(): bool
    {
        return $this->tieneAsignaciones() || $this->tieneArchivos();
    }

    public function tieneAsignaciones(): bool
    {
        return DB::table('entidades_obligaciones')->where('id_obligacion', $this->id)->where('estado', 1)->exists();
    }

    public function tieneArchivos(): bool
    {
        return DB::table('archivos_obligaciones_camaras')->where('id_obligacion', $this->id)->where('estado', 1)->exists();
    }
}
