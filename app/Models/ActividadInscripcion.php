<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActividadInscripcion extends Model
{
    protected $table = 'actividad_inscripciones';

    protected $primaryKey = 'id_inscripcion';

    public $timestamps = false;

    protected $fillable = [
        'id_actividad',
        'id_voluntario',
        'estado',
        'fecha_inscripcion',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inscripcion' => 'datetime',
        ];
    }
}
