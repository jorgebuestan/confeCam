<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Noticia extends Model
{
    use HasFactory;

    protected $table = 'noticias';

    protected $fillable = [
        'titulo',
        'contenido',
        'imagen_url',
        'es_general',
        'estado',
        'published_at',
    ];

    protected $casts = [
        'es_general' => 'boolean',
        'estado' => 'integer',
        'published_at' => 'datetime',
    ];

    public function camaras(): BelongsToMany
    {
        return $this->belongsToMany(Camara::class, 'noticias_camaras')
            ->withPivot('estado')
            ->withTimestamps();
    }

    public function noticiasCamaras(): HasMany
    {
        return $this->hasMany(NoticiaCamara::class, 'noticia_id');
    }

    public function scopeForCamara(Builder $query, int $camaraId): Builder
    {
        return $query->whereHas('camaras', function (Builder $q) use ($camaraId) {
            $q->where('camaras.id', $camaraId);
        });
    }
}
