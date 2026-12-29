<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TGaleriaFoto extends Model
{
    protected $table = 'tgaleria_foto';

    protected $fillable = ['galeria_id', 'path', 'thumb', 'caption', 'width', 'height', 'sort_order'];

    protected $hidden = ['created_at', 'updated_at'];

    protected $casts = [
        'is_protected' => 'boolean',
        'width'        => 'integer',
        'height'       => 'integer',
        'sort_order'   => 'integer',
    ];
}
