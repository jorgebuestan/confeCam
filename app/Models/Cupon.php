<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cupon extends Model
{
    use HasFactory;

    protected $table = 'cupones';

    protected $fillable = [
        'beneficio_id', 'codigo', 'emitido_a_usuario_id', 'emitido_por_sucursal_id', 'estado', 'expira_en'
    ];

    protected $casts = [
        'expira_en' => 'datetime',
        'estado' => 'integer',
    ];

    public function beneficio()
    {
        return $this->belongsTo(Beneficio::class);
    }

    public function sucursal()
    {
        return $this->belongsTo(Sucursal::class, 'emitido_por_sucursal_id');
    }
}
