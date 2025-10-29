<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;
use Illuminate\Support\Facades\DB;

class Entidad extends Model
{
    use HasFactory, LogsActivity;
    protected $table = 'entidades';
    protected $fillable = [
        'ruc',
        'entidad',
        'entidad_busqueda',
        'id_tipo_entidad',
        'alcance',
        'direccion',
        'telefono',
        'representante',
        'telefono_representante',
        'id_pais',
        'id_provincia',
        'id_canton',
        'estado'
    ];

    public function obligaciones()
    {
        return $this->hasMany(EntidadObligacion::class, 'id_entidad', 'id');
    }

    public function enUso(): bool
    {
        return $this->tieneObligaciones();
    }

    public function tieneObligaciones(): bool
    {
        return DB::table('entidades_obligaciones')
            ->where('id_entidad', $this->id)
            ->where('estado', 1)
            ->exists();
    }
}
