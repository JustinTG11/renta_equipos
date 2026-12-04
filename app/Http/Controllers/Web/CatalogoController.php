<?php

namespace App\Http\Controllers\Web;

use App\Enums\EstadoEquipo;
use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Models\Equipo;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** RF-09: catálogo con filtros por categoría, texto y fechas. */
class CatalogoController extends Controller
{
    public function index(Request $request): View
    {
        $filtros = $request->validate([
            'categoria_id' => ['nullable', 'integer'],
            'buscar' => ['nullable', 'string', 'max:60'],
            'desde' => ['nullable', 'date_format:Y-m-d', 'required_with:hasta'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'required_with:desde', 'after:desde'],
        ]);

        $equipos = Equipo::with('categoria')
            ->where('estado', EstadoEquipo::DISPONIBLE)
            ->when($filtros['categoria_id'] ?? null, fn ($q, $id) => $q->where('categoria_id', $id))
            ->when($filtros['buscar'] ?? null, fn ($q, $texto) => $q->where(fn ($q) => $q
                ->where('nombre', 'ilike', "%{$texto}%")
                ->orWhere('marca', 'ilike', "%{$texto}%")))
            ->when(isset($filtros['desde']), fn ($q) => $q->libresEntre($filtros['desde'], $filtros['hasta']))
            ->orderBy('categoria_id')->orderBy('nombre')
            ->paginate(12)
            ->withQueryString();

        return view('catalogo', [
            'equipos' => $equipos,
            'categorias' => Categoria::where('activa', true)->orderBy('nombre')->get(),
            'filtros' => $filtros,
            'ocupadosHoy' => Equipo::idsOcupadosHoy(),
        ]);
    }
}
