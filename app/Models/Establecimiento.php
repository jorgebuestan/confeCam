<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;
use Illuminate\Support\Facades\DB;

class Establecimiento extends Model
{
    use HasFactory, LogsActivity;
    protected $table = 'establecimientos';
    protected $fillable = [
        'secuencial',
        'nombre_comercial',
        'id_camara',
        'id_pais',
        'id_provincia',
        'id_canton',
        'id_parroquia',
        'calle',
        'manzana',
        'numero',
        'interseccion',
        'referencia',
        'correo',
        'telefono1',
        'telefono2',
        'telefono3',
        'fecha_inicio_actividades',
        'fecha_reinicio_actividades',
        'fecha_cese_actividades',
        'actividades_economicas',
        'nombres_contacto',
        'apellidos_contacto',
        'telefono_contacto',
        'email_contacto',
        'estado'
    ];

    public function camara()
    {
        return $this->belongsTo(Camara::class, 'id_camara');
    }

    public function enUso(): bool
    {
        return $this->tieneObligacionesAsignadas();
    }

    public function tieneObligacionesAsignadas(): bool
    {
        return DB::table('camaras_obligaciones')
            ->where('id_establecimiento', $this->id)
            ->where('estado', 1)
            ->exists();
    }
}
