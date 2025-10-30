<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TipoInstitucion extends Model
{
    use HasFactory;

    protected $table = 'tipos_institucion';

    protected $fillable = [
        'nombreTipoInstitucion',
        'estado',
    ];
    
    //Funcion para convertir a mayusculas 
    public function setNombreCargosAttribute($value)
    {
        $this->attributes['nombreTipoInstitucion'] = strtoupper($value);
    }
   
}