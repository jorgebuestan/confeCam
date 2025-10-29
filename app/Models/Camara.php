<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;
use App\Models\AppBanner;

class Camara extends Model
{
    use HasFactory, LogsActivity;
    protected $table = 'camaras';
    protected $fillable = [
        'logo',
        'fecha_ingreso',
        'ruc',
        'razon_social',
        'tipo_institucion',
        'numero_resolucion_acuerdo',
        'ministerio_emisor_resolucion',
        'cedula_representante_legal',
        'representante_legal',
        'telefono_representante_legal',
        'correo_representante_legal',
        'cargo_representante_legal',
        'direccion_representante_legal',
        'estado'
    ];

    public function datos_tributarios()
    {
        return $this->hasOne(DatoTributario::class, 'id_camara', 'id');
    }

    public function users()
    {
        return $this->hasMany(User::class, 'camara_id');
    }

    // OJO: Establecimientos usa id_camara (no camara_id)
    public function establecimientos()
    {
        return $this->hasMany(Establecimiento::class, 'id_camara');
    }

    public function documentos()
    {
        // DocumentoCamara también usa id_camara
        return $this->hasMany(DocumentoCamara::class, 'id_camara', 'id');
    }

    public function noticias()
    {
        return $this->belongsToMany(Noticia::class, 'noticias_camaras')
            ->withPivot('estado')
            ->withTimestamps();
    }

    public function noticiasCamaras()
    {
        return $this->hasMany(NoticiaCamara::class, 'camara_id');
    }

    public function appBanners()
    {
        return $this->hasMany(AppBanner::class, 'camara_id');
    }
}
