<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;
use App\Models\Concerns\ScopesByCamara;

class DocumentoCamara extends Model
{
    use HasFactory, LogsActivity;
     use ScopesByCamara; // y al consultar: ->visibleByCamara('id_camara')
    
    protected $table = 'documentos_camaras';
    protected $fillable = [
        'id_camara',
        'id_tipo_documento',
        'url',
        'nombre',
        'titulo',
        'estado'
    ];

    public function camara()
    {
        return $this->belongsTo(Camara::class, 'id_camara', 'id');
    }
}
