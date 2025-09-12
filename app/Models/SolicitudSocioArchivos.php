<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SolicitudSocioArchivos extends Model
{
    use HasFactory;

    protected $table = 'solicitud_socios_archivos';
    protected $fillable = ['solicitud_id','nombre_original','ruta','mime','size'];

    public function solicitud()
    {
        return $this->belongsTo(SolicitudSocio::class, 'solicitud_id');
    }
}
