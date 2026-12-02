<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PuntoAcopio extends Model
{
    protected $table = 'puntos_acopio';
    protected $primaryKey = 'id_punto';
    protected $fillable = ['sede','nombre','direccion','referencia','telefono','horario','insumos_prioritarios','maps_url','orden','activo'];
    protected function casts(): array
    {
        return ['activo'=>'boolean','orden'=>'integer'];
    }
}
