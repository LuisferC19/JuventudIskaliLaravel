<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Actividad extends Model
{
    protected $table = 'actividades';

    protected $primaryKey = 'id_actividad';

    public $timestamps = false;

    protected $fillable = [
        'titulo',
        'tipo',
        'descripcion',
        'lugar',
        'cupo',
        'que_llevar',
        'fecha_inicio',
        'fecha_fin',
        'zona',
        'estado',
        'publicar_en_web',
        'puntos',
        'id_responsable',
        'creado_en',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'datetime',
            'fecha_fin' => 'datetime',
            'puntos' => 'integer',
            'creado_en' => 'datetime',
            'publicar_en_web' => 'boolean',
        ];
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_responsable', 'id_usuario');
    }

    public function asistencias(): HasMany
    {
        return $this->hasMany(AsistenciaVoluntario::class, 'id_actividad', 'id_actividad');
    }
}
