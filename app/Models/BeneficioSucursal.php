<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BeneficioSucursal extends Model
{
    use HasFactory;

    protected $table = 'beneficios_sucursales';

    public $timestamps = true;

    protected $fillable = [
        'beneficio_id',
        'sucursal_id',
    ];

    public function beneficio()
    {
        return $this->belongsTo(Beneficio::class);
    }

    public function sucursal()
    {
        return $this->belongsTo(Sucursal::class);
    }
}
