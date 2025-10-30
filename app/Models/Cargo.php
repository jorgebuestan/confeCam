<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cargo extends Model
{
    use HasFactory;

    protected $fillable = [
        'nombreCargos',
        //'descripcion',
        //'salario',
    ];
//Funcion para convertir a mayusculas 
public function setNombreCargosAttribute($value)
    {
        $this->attributes['nombreCargos'] = strtoupper($value);
    }
   
}