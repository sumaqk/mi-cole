<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TGaleria extends Model
{
    protected $table = 'tgaleria';

    protected $fillable = ['title', 'place', 'audience', 'event_date', 'description', 'status'];

    protected $casts = [
        'event_date'   => 'date:Y-m-d',
        'status'       => 'boolean',
        'is_protected' => 'boolean',
        'cover_id'     => 'integer',
    ];

    public function fotos()
    {
        return $this->hasMany(TGaleriaFoto::class, 'galeria_id')->orderBy('sort_order')->orderBy('id');
    }

    /** Publicadas y con fotos, la más reciente primero (sin fecha, después; las originales, al final y en su orden). */
    public function scopePublicadas($query)
    {
        return $query->where('status', 1)->has('fotos')->with('fotos')
            ->orderByRaw('event_date IS NULL')->orderByDesc('event_date')
            ->orderByRaw('is_protected * id')->orderByDesc('id');
    }
}
