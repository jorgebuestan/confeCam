<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class SocioAdherente extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'socios_adherentes';
    protected $fillable = ['id_socio', 'id_adherente', 'estado'];

    // Relaciones correctas (FK en esta tabla -> belongsTo)
    public function socio()
    {
        return $this->belongsTo(Socio::class, 'id_socio');
    }

    public function adherente()
    {
        return $this->belongsTo(Adherente::class, 'id_adherente');
    }

    // Si tu historial es único por vínculo, hasOne está bien; si guardas múltiples eventos, usa hasMany
    public function historial()
    {
        return $this->hasOne(HistorialSocioAdherente::class, 'id_socio_adherente');
    }

    // Scopes
    public function scopeActivos(Builder $q): Builder
    {
        return $q->where('socios_adherentes.estado', 1);
    }
    
    public function scopeVisibles(Builder $q): Builder
    {
        return $q->whereIn('socios_adherentes.estado', [1, 2]);
    }

    // Scope por cámara (pivot camaras_socios con vínculo activo)
    public function scopeByCamara(Builder $q, int $camaraId): Builder
    {
        return $q->join('camaras_socios as cs', function ($j) use ($camaraId) {
            $j->on('cs.socio_id', '=', 'socios_adherentes.id_socio')
                ->where('cs.camara_id', $camaraId)
                ->where('cs.estado', 1);
        });
    }
}
