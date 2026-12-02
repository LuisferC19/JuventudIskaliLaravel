<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CmsBanner extends Model
{
    protected $table = 'cms_banners';
    protected $primaryKey = 'id_banner';
    protected $fillable = ['titulo','texto','imagen','alt','boton_texto','boton_url','orden','activo','visible_desde','visible_hasta','id_usuario'];
    protected function casts(): array
    {
        return ['activo'=>'boolean','orden'=>'integer','visible_desde'=>'date','visible_hasta'=>'date'];
    }
}
