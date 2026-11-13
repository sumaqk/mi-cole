<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TPrestador extends Model
{
    protected $table = 'tprestador';
    protected $primaryKey = 'idPrestador';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'codigo', 'name', 'tipo', 'origen',
        'presidente', 'presidente_telefono', 'operador', 'operador_telefono', 'tesorero',
        'ultima_eleccion', 'asociados', 'cobra_cuota', 'cuota_familiar',
        'inscrito_municipalidad', 'supervisado_municipalidad', 'fecha_datass', 'observacion',
    ];

    protected $casts = [
        'cobra_cuota'               => 'boolean',
        'inscrito_municipalidad'    => 'boolean',
        'supervisado_municipalidad' => 'boolean',
        'asociados'                 => 'integer',
        'cuota_familiar'            => 'float',
        'ultima_eleccion'           => 'date:Y-m-d',
        'fecha_datass'              => 'date:Y-m-d',
    ];

    public function tSistemaAgua()
    {
        return $this->hasMany(TSistemaAgua::class, 'idPrestador', 'idPrestador');
    }

    public function tInstitution()
    {
        return $this->hasMany(TInstitution::class, 'idPrestador', 'idPrestador');
    }
}
