<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\ScopesByCamara;

class SolicitudSocio extends Model
{
    use HasFactory, LogsActivity;
    use ScopesByCamara;

    protected $table = 'solicitudes_de_socios';

    public const EN_PROCESO  = 1;
    public const EN_REVISION = 2;
    public const APROBADO    = 3;
    public const RECHAZADO   = 4;

    protected $fillable = [
        'camara_id',
        'fecha_ingreso',

        'id_tipo_personeria',
        'id_tipo_identificacion',
        'identificacion',

        'razon_social',
        'nombre_persona',

        'correo',
        'telefono',

        'pais_id',
        'provincia_id',
        'canton_id',
        'parroquia_id',
        'direccion',

        'cedula_representante',
        'nombre_representante',
        'apellido_representante',

        'id_estado_formulario',
        'socio_id',
        'aprobado_at',
        'rechazado_at',
        'motivo_rechazo',
    ];

    protected $casts = [
        'fecha_ingreso' => 'date',
        'aprobado_at'   => 'datetime',
        'rechazado_at'  => 'datetime',
    ];

    public function getEstadoBadgeAttribute(): string
    {
        return match ($this->id_estado_formulario) {
            self::EN_PROCESO  => 'badge bg-secondary',
            self::EN_REVISION => 'badge bg-info',
            self::APROBADO    => 'badge bg-success',
            self::RECHAZADO   => 'badge bg-danger',
            default           => 'badge bg-light text-dark',
        };
    }

    public function archivos()
    {
        return $this->hasMany(SolicitudSocioArchivos::class, 'solicitud_id');
    }

    public function camara()
    {
        return $this->belongsTo(Camara::class, 'camara_id');
    }

    // app/Models/SolicitudSocio.php
    public function estado()
    {
        // FK: id_estado_formulario → tabla: estados_formulario_socio
        return $this->belongsTo(EstadoFormulario::class, 'id_estado_formulario');
    }

    public function tipoPersoneria()
    {
        // FK: id_tipo_personeria
        return $this->belongsTo(TipoPersoneria::class, 'id_tipo_personeria');
    }

    public function tipoIdentificacion()
    {
        // FK: id_tipo_identificacion (nullable)
        return $this->belongsTo(TipoIdentificacion::class, 'id_tipo_identificacion');
    }
}
