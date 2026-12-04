<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoEquipo;
use App\Enums\EstadoReserva;
use App\Http\Controllers\Controller;
use App\Http\Requests\EquipoRequest;
use App\Http\Resources\EquipoResource;
use App\Models\Equipo;
use App\Models\ReservaItem;
use App\Services\ImagenEquipoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/** Módulo 2: catálogo (RF-08 a RF-11). */
class EquipoController extends Controller
{
    /**
     * RF-09: GET /equipos?categoria_id=&buscar=&desde=&hasta=
     * Si se envían desde y hasta, solo devuelve los libres en ese rango.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filtros = $request->validate([
            'categoria_id' => ['nullable', 'integer'],
            'buscar' => ['nullable', 'string', 'max:60'],
            'desde' => ['nullable', 'date_format:Y-m-d', 'required_with:hasta'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'required_with:desde', 'after:desde'],
            'por_pagina' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $equipos = Equipo::with('categoria')
            ->where('estado', EstadoEquipo::DISPONIBLE)
            ->when($filtros['categoria_id'] ?? null, fn ($q, $id) => $q->where('categoria_id', $id))
            ->when($filtros['buscar'] ?? null, fn ($q, $texto) => $q->where(fn ($q) => $q
                ->where('nombre', 'ilike', "%{$texto}%")
                ->orWhere('marca', 'ilike', "%{$texto}%")
                ->orWhere('modelo', 'ilike', "%{$texto}%")))
            ->when(isset($filtros['desde']), fn ($q) => $q->libresEntre($filtros['desde'], $filtros['hasta']))
            ->orderBy('nombre')
            ->paginate($filtros['por_pagina'] ?? 15);

        return EquipoResource::collection($equipos);
    }

    public function show(Equipo $equipo): EquipoResource
    {
        return new EquipoResource($equipo->load('categoria'));
    }

    /** RF-10: rangos ocupados desde hoy en adelante. */
    public function disponibilidad(Equipo $equipo): JsonResponse
    {
        $ocupado = ReservaItem::where('equipo_id', $equipo->id)
            ->whereHas('reserva', fn ($q) => $q->where(fn ($q) => $q
                ->where(fn ($q) => $q->whereIn('estado', EstadoReserva::valoresActivos())->where('fecha_fin', '>=', today()))
                ->orWhere(fn ($q) => $q->sinDevolver())))
            ->with('reserva:id,fecha_inicio,fecha_fin,estado')
            ->get()
            ->map(fn ($item) => [
                'desde' => $item->reserva->fecha_inicio->toDateString(),
                // Si no se devolvió a tiempo, sigue ocupado al menos hasta mañana.
                'hasta' => ($item->reserva->fecha_fin->lt(today()) ? today()->addDay() : $item->reserva->fecha_fin)->toDateString(),
                'estado' => $item->reserva->estado->value,
            ])
            ->sortBy('desde')
            ->values();

        return response()->json([
            'equipo_id' => $equipo->id,
            'estado_equipo' => $equipo->estado->value,
            'fechas_ocupadas' => $ocupado,
        ]);
    }

    public function store(EquipoRequest $request): JsonResponse
    {
        $equipo = Equipo::create($request->safe()->except('imagen'));
        if ($request->hasFile('imagen')) {
            app(ImagenEquipoService::class)->guardar($equipo, $request->file('imagen'));
        }

        return (new EquipoResource($equipo->load('categoria')))->response()->setStatusCode(201);
    }

    public function update(EquipoRequest $request, Equipo $equipo): EquipoResource
    {
        $equipo->update($request->safe()->except('imagen'));

        return new EquipoResource($equipo->load('categoria'));
    }

    /** RF-11 */
    public function cambiarEstado(Request $request, Equipo $equipo): EquipoResource
    {
        $datos = $request->validate(['estado' => ['required', Rule::enum(EstadoEquipo::class)]]);
        $equipo->update($datos);

        return new EquipoResource($equipo->load('categoria'));
    }

    /** RF-42: POST /equipos/{equipo}/imagen (multipart, campo "imagen"). Reemplaza la foto anterior. */
    public function subirImagen(Request $request, Equipo $equipo, ImagenEquipoService $imagenes): EquipoResource
    {
        $request->validate(['imagen' => ['required', ...ImagenEquipoService::REGLAS]]);

        return new EquipoResource($imagenes->guardar($equipo, $request->file('imagen'))->load('categoria'));
    }

    /** RF-42: DELETE /equipos/{equipo}/imagen */
    public function quitarImagen(Equipo $equipo, ImagenEquipoService $imagenes): EquipoResource
    {
        return new EquipoResource($imagenes->quitar($equipo)->load('categoria'));
    }
}
