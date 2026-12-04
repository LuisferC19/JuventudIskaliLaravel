<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CmsAjuste extends Model
{
    protected $table = 'cms_ajustes';
    protected $primaryKey = 'clave';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = true;
    const CREATED_AT = null;

    protected $fillable = ['clave', 'valor', 'grupo'];
}
