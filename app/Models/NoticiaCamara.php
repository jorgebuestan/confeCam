<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NoticiaCamara extends Model
{
    use HasFactory;

    protected $table = 'noticias_camaras';

    protected $fillable = [
        'noticia_id',
        'camara_id',
        'estado',
    ];

    protected $casts = [
        'estado' => 'integer',
    ];

    public function noticia(): BelongsTo
    {
        return $this->belongsTo(Noticia::class, 'noticia_id');
    }

    public function camara(): BelongsTo
    {
        return $this->belongsTo(Camara::class, 'camara_id');
    }
}
