<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CmsEje extends Model
{
    protected $table = 'cms_ejes';
    protected $primaryKey = 'id_eje';

    protected $fillable = [
        'clave', 'nombre', 'descripcion', 'proyectos', 'imagen', 'alt', 'orden', 'activo',
    ];

    protected function casts(): array
    {
        return [
            'orden' => 'integer',
            'activo' => 'boolean',
        ];
    }

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true)->orderBy('orden');
    }
}
