<?php

namespace App\Http\Controllers\Web;

use App\Enums\EstadoEquipo;
use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Models\Equipo;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** RF-44: página de inicio pública. Todo lo que muestra sale de la base de datos y de config/alquiler.php. */
class InicioController extends Controller
{
    public function __invoke(Request $request): View
    {
        $categorias = Categoria::where('activa', true)
            ->whereHas('equipos', fn ($q) => $q->where('estado', EstadoEquipo::DISPONIBLE))
            ->orderBy('nombre')->get();
        $categoria = $categorias->firstWhere('id', $request->integer('categoria'));
        $disponibles = Equipo::with('categoria')->where('estado', EstadoEquipo::DISPONIBLE);

        return view('inicio', [
            'categorias' => $categorias,
            'categoria' => $categoria,
            'equipos' => (clone $disponibles)
                ->when($categoria, fn ($q) => $q->where('categoria_id', $categoria->id))
                ->orderBy('categoria_id')->orderBy('nombre')->limit(12)->get(),
            'ocupadosHoy' => Equipo::idsOcupadosHoy(),
            // Una foto por categoría para la portada
            'portada' => (clone $disponibles)->whereNotNull('imagen')->orderBy('id')->get()->unique('categoria_id')->take(4)->values(),
            'ejemplo' => (clone $disponibles)->orderBy('id')->first(),
        ]);
    }
}
