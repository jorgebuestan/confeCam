<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sucursal extends Model
{
    use HasFactory;

    protected $table = 'sucursales';

    protected $fillable = [
        'negocio_id',
        'nombre',
        'email',
        'password',
        'ciudad',
        'zona',
        'id_camara',
        'activo',
    ];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'activo' => 'boolean',
        'id_camara' => 'integer',
        'password' => 'hashed',
    ];

    public function negocio(): BelongsTo
    {
        return $this->belongsTo(Negocio::class);
    }

    public function camara(): BelongsTo
    {
        return $this->belongsTo(Camara::class, 'id_camara');
    }

    public function horarios(): HasMany
    {
        return $this->hasMany(SucursalHorario::class);
    }
}
