<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CmsHito extends Model
{
    protected $table = 'cms_hitos';
    protected $primaryKey = 'id_hito';

    protected $fillable = [
        'anio', 'titulo', 'texto', 'imagen', 'alt', 'activo',
    ];

    protected function casts(): array
    {
        return [
            'anio' => 'integer',
            'activo' => 'boolean',
        ];
    }

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true)->orderBy('anio');
    }
}
