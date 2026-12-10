<?php

namespace App\Models;

use App\Enums\EstadoEquipo;
use App\Enums\EstadoReserva;
use App\Models\Concerns\PerteneceAEmpresa;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class Equipo extends Model
{
    use HasFactory, PerteneceAEmpresa;

    protected $attributes = [
        'estado' => 'DISPONIBLE',
    ];

    protected $fillable = [
        'categoria_id', 'nombre', 'marca', 'modelo', 'numero_serie', 'descripcion', 'imagen',
        'tarifa_diaria', 'monto_deposito', 'valor_reposicion', 'estado',
    ];

    protected function casts(): array
    {
        return [
            'tarifa_diaria' => 'decimal:2',
            'monto_deposito' => 'decimal:2',
            'valor_reposicion' => 'decimal:2',
            'estado' => EstadoEquipo::class,
        ];
    }

    /** URL pública de la foto, o null si el equipo no tiene foto. */
    public function imagenUrl(): ?string
    {
        return $this->imagen ? asset('storage/'.$this->imagen) : null;
    }

    /** Foto incrustada para el comprobante. Solo JPG: dompdf necesita la extensión GD para los demás formatos. */
    public function imagenParaPdf(): ?string
    {
        $ruta = $this->imagen ? Storage::disk('public')->path($this->imagen) : null;

        if (! $ruta || ! is_file($ruta) || (@getimagesize($ruta)[2] ?? null) !== IMAGETYPE_JPEG) {
            return null;
        }

        return 'data:image/jpeg;base64,'.base64_encode((string) file_get_contents($ruta));
    }

    /**
     * Un equipo disponible con foto por categoría, para la portada y el login.
     *
     * @return Collection<int, self>
     */
    public static function portada(): Collection
    {
        return self::with('categoria')->where('estado', EstadoEquipo::DISPONIBLE)->whereNotNull('imagen')
            ->orderBy('id')->get()->unique('categoria_id')->take(4)->values()->toBase();
    }

    /**
     * RF-10: rangos ocupados desde hoy. El día "hasta" ya está libre.
     *
     * @return Collection<int, array{desde: CarbonInterface, hasta: CarbonInterface, estado: string}>
     */
    public function rangosOcupados(): Collection
    {
        return $this->reservaItems()
            ->whereHas('reserva', fn ($q) => $q->where(fn ($q) => $q
                ->where(fn ($q) => $q->whereIn('estado', EstadoReserva::valoresActivos())->where('fecha_fin', '>=', today()))
                ->orWhere(fn ($q) => $q->sinDevolver())))
            ->with('reserva:id,fecha_inicio,fecha_fin,estado')
            ->get()
            ->map(fn (ReservaItem $item) => [
                'desde' => $item->reserva->fecha_inicio,
                // Si no se devolvió a tiempo, sigue ocupado al menos hasta mañana.
                'hasta' => $item->reserva->fecha_fin->lt(today()) ? today()->addDay() : $item->reserva->fecha_fin,
                'estado' => $item->reserva->estado->value,
            ])
            ->sortBy('desde')
            ->values()
            ->toBase();
    }

    /** @return list<int> */
    public static function idsOcupadosHoy(): array
    {
        return self::ocupadosEntre(today()->toDateString(), today()->addDay()->toDateString())->pluck('id')->all();
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    public function reservaItems(): HasMany
    {
        return $this->hasMany(ReservaItem::class);
    }

    /**
     * RN-01: equipos que tienen una reserva activa que se cruza con [desde, hasta).
     */
    public function scopeOcupadosEntre(Builder $query, string $desde, string $hasta): Builder
    {
        return $query->whereHas('reservaItems.reserva', fn (Builder $q) => $q->ocupanEntre($desde, $hasta));
    }

    public function scopeLibresEntre(Builder $query, string $desde, string $hasta): Builder
    {
        return $query->whereDoesntHave('reservaItems.reserva', fn (Builder $q) => $q->ocupanEntre($desde, $hasta));
    }
}
