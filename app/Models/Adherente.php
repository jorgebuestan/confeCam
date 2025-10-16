<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Laravel\Sanctum\HasApiTokens;

class Adherente extends Model
{
    use HasApiTokens, HasFactory, LogsActivity;

    protected $table = 'adherentes';
    protected $fillable = [
        'foto',
        'fecha_ingreso',
        'id_tipo_identificacion',
        'identificacion',
        'ruc',
        'nombres',
        'apellidos',
        'correo',
        'password',
        'telefono',
        'id_pais',
        'id_provincia',
        'id_canton',
        'id_parroquia',
        'calle',
        'manzana',
        'numero',
        'interseccion',
        'referencia',
        'observaciones',
        'estado'
    ];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'password' => 'hashed',
    ];

    // Relaciones (FK en esta tabla -> belongsTo)
    public function tipo_identificacion()
    {
        return $this->belongsTo(TipoIdentificacion::class, 'id_tipo_identificacion');
    }

    public function pais()
    {
        return $this->belongsTo(Pais::class, 'id_pais');
    }

    public function provincia()
    {
        return $this->belongsTo(Provincia::class, 'id_provincia');
    }

    public function canton()
    {
        return $this->belongsTo(Canton::class, 'id_canton');
    }

    public function parroquia()
    {
        return $this->belongsTo(Parroquia::class, 'id_parroquia');
    }

    // Scopes convenientes
    public function scopeVisibles(Builder $q): Builder
    {
        return $q->whereIn('estado', [1, 2]);
    } // 1=Afiliado/Activo, 2=Visible

    public function scopeActivos(Builder $q): Builder
    {
        return $q->where('estado', 1);
    }
}
