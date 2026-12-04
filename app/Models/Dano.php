<?php

namespace App\Models;

use App\Enums\SeveridadDano;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Dano extends Model
{
    protected $table = 'danos';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'severidad' => SeveridadDano::class,
            'costo' => 'decimal:2',
        ];
    }

    public function inspeccion(): BelongsTo
    {
        return $this->belongsTo(Inspeccion::class);
    }
}
