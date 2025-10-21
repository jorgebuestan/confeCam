<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HistorialCanje extends Model
{
    use HasFactory;

    protected $table = 'historial_canjes';

    protected $fillable = [
        'beneficio_id', 'sucursal_id', 'codigo_id', 'canjeado_en', 'meta'
    ];

    protected $casts = [
        'canjeado_en' => 'datetime',
        'meta' => 'array',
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
