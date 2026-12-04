<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CmsPublicacion extends Model
{
    protected $table = 'cms_publicaciones';
    protected $primaryKey = 'id_publicacion';
    protected $fillable = ['titulo','descripcion','imagen','alt','categoria','fecha_jornada','sin_menores_confirmado','destacado','activo','id_usuario'];
    protected function casts(): array
    {
        return ['sin_menores_confirmado'=>'boolean','destacado'=>'boolean','activo'=>'boolean','fecha_jornada'=>'date'];
    }
}
