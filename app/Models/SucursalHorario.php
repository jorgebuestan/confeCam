<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SucursalHorario extends Model
{
    use HasFactory;

    protected $table = 'sucursal_horarios';

    protected $fillable = [
        'sucursal_id',
        'dia_semana',
        'abre',
        'cierra',
        'cerrado',
    ];

    protected $casts = [
        'dia_semana' => 'integer',
        'cerrado' => 'boolean',
    ];

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class);
    }
}
