<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Beneficio extends Model
{
    use HasFactory;

    protected $table = 'beneficios';

    protected $fillable = [
        'negocio_id',
        'titulo',
        'descripcion',
        'restricciones',
        'imagen_url',
        'aplica_a_todas',
        'fecha_inicio',
        'fecha_fin',
        'activo',
        'stock_total',
        'limite_por_usuario',
    ];

    protected $casts = [
        'fecha_inicio' => 'datetime',
        'fecha_fin' => 'datetime',
        'activo' => 'boolean',
        'aplica_a_todas' => 'boolean',
    ];

    protected $attributes = [
        'activo' => true,
    ];

    /* ========= Relaciones ========= */

    public function negocio()
    {
        return $this->belongsTo(Negocio::class);
    }

    public function sucursales()
    {
        return $this->belongsToMany(Sucursal::class, 'beneficios_sucursales')
            ->withTimestamps();
    }

    public function cupones()
    {
        return $this->hasMany(Cupon::class);
    }

    /* ========= Accessors para la vista ========= */

    public function getFechaInicioFormatoAttribute(): string
    {
        return $this->fecha_inicio?->format('d/m/Y') ?? '-';
    }

    public function getFechaFinFormatoAttribute(): string
    {
        return $this->fecha_fin?->format('d/m/Y') ?? '-';
    }

    public function getStockTotalTextoAttribute(): string
    {
        return $this->stock_total !== null ? (string) $this->stock_total : '—';
    }

    public function getLimitePorUsuarioTextoAttribute(): string
    {
        return $this->limite_por_usuario !== null ? (string) $this->limite_por_usuario : '—';
    }

    public function getAmbitoLabelAttribute(): string
    {
        return $this->aplica_a_todas ? 'General' : 'Específico';
    }

    public function getAmbitoBadgeColorAttribute(): string
    {
        return $this->aplica_a_todas ? 'primary' : 'warning';
    }

    /* ========= Scopes útiles ========= */

    public function scopeActivos($q)
    {
        return $q->where('activo', true);
    }

    public function scopeVigentes($q, $at = null)
    {
        $at = $at ? \Carbon\Carbon::parse($at) : now();

        return $q->where(function ($q) use ($at) {
            $q->whereNull('fecha_inicio')->orWhere('fecha_inicio', '<=', $at);
        })->where(function ($q) use ($at) {
            $q->whereNull('fecha_fin')->orWhere('fecha_fin', '>=', $at);
        });
    }

    public function scopeDeNegocio($q, int $negocioId)
    {
        return $q->where('negocio_id', $negocioId);
    }

    /**
     * Beneficios visibles para una sucursal (general del mismo negocio o específicos vinculados)
     */
    public function scopeVisiblesParaSucursal($q, int $sucursalId)
    {
        return $q->where(function ($q) use ($sucursalId) {
            $q->where(function ($q) use ($sucursalId) {
                $q->where('aplica_a_todas', true)
                    ->whereIn('negocio_id', function ($sub) use ($sucursalId) {
                        $sub->from('sucursales')->select('negocio_id')->where('id', $sucursalId);
                    });
            })->orWhere(function ($q) use ($sucursalId) {
                $q->where('aplica_a_todas', false)
                    ->whereIn('id', function ($sub) use ($sucursalId) {
                        $sub->from('beneficios_sucursales')->select('beneficio_id')
                            ->where('sucursal_id', $sucursalId);
                    });
            });
        });
    }

    /* ========= Helpers de negocio ========= */

    public function estaVigente(\DateTimeInterface $at = null): bool
    {
        $at = $at ? \Carbon\Carbon::instance(\Carbon\Carbon::parse($at)) : now();
        if ($this->fecha_inicio && $at->lt($this->fecha_inicio)) {
            return false;
        }

        if ($this->fecha_fin && $at->gt($this->fecha_fin)) {
            return false;
        }

        return (bool) $this->activo;
    }
}
