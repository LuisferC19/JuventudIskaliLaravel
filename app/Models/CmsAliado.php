<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CmsAliado extends Model
{
    protected $table = 'cms_aliados';
    protected $primaryKey = 'id_aliado';
    protected $fillable = ['nombre','logo','url','tipo','nivel','orden','activo'];
    protected function casts(): array
    {
        return ['activo'=>'boolean','orden'=>'integer'];
    }
}
