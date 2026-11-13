<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TSistemaAgua extends Model
{
    protected $table = 'tsistema_agua';
    protected $primaryKey = 'idSistema';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'idPrestador', 'codigo', 'name', 'centro_poblado', 'ubigeo_ccpp',
        'estado_infraestructura', 'tipo_sistema', 'agua_24h', 'tiene_clorador', 'clora',
        'tipo_clorador', 'recarga_cloro', 'mide_cloro', 'poblacion', 'viviendas', 'observacion',
    ];

    protected $casts = [
        'agua_24h'       => 'boolean',
        'tiene_clorador' => 'boolean',
        'clora'          => 'boolean',
        'mide_cloro'     => 'boolean',
        'poblacion'      => 'integer',
        'viviendas'      => 'integer',
    ];

    public function tPrestador()
    {
        return $this->belongsTo(TPrestador::class, 'idPrestador', 'idPrestador');
    }

    public function tInstitution()
    {
        return $this->hasMany(TInstitution::class, 'idSistema', 'idSistema');
    }
}
