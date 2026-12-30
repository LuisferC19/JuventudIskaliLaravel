<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BeneficiarioGrupo extends Model
{
    protected $table = 'beneficiarios_grupos';

    protected $primaryKey = 'id_beneficiario';

    public $timestamps = false;

    protected $fillable = [
        'id_beneficiario',
        'nombre_grupo',
        'representante',
    ];

    public function beneficiario(): BelongsTo
    {
        return $this->belongsTo(Beneficiario::class, 'id_beneficiario', 'id_beneficiario');
    }
}
