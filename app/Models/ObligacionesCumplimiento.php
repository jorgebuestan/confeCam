<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ObligacionesCumplimiento extends Model
{
    use HasFactory;

    protected $table = 'obligaciones_cumplimientos';
    protected $fillable = ['origen', 'asign_id', 'periodo', 'fecha_cumplimiento', 'archivo', 'observacion'];
}
