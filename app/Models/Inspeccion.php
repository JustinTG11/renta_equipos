<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inspeccion extends Model
{
    protected $table = 'inspecciones';

    protected $guarded = ['id'];

    public function reservaItem(): BelongsTo
    {
        return $this->belongsTo(ReservaItem::class);
    }

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(User::class, 'empleado_id');
    }

    public function danos(): HasMany
    {
        return $this->hasMany(Dano::class);
    }
}
