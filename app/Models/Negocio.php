<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Negocio extends Model
{
    use HasFactory;

    protected $table = 'negocios';

    protected $fillable = [
        'categoria_id',
        'nombre',
        'descripcion',
        'imagen_principal',
        'telefono_contacto',
        'logo_url',
        'redes',
        'activo',
    ];

    protected $casts = [
        'redes' => 'array',
        'activo' => 'boolean',
    ];

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(NegocioCategoria::class, 'categoria_id');
    }

    public function sucursales(): HasMany
    {
        return $this->hasMany(Sucursal::class);
    }

    public function beneficios(): HasMany
    {
        return $this->hasMany(Beneficio::class);
    }
}
