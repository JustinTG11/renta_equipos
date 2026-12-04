<?php

namespace App\Http\Controllers\Web;

use App\Enums\EstadoEquipo;
use App\Http\Controllers\Controller;
use App\Http\Requests\EquipoRequest;
use App\Models\Categoria;
use App\Models\Equipo;
use App\Models\User;
use App\Services\ImagenEquipoService;
use App\Services\ReporteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Pantallas del administrador: equipos, usuarios y reportes. */
class AdminController extends Controller
{
    public function equipos(): View
    {
        return view('admin.equipos', [
            'equipos' => Equipo::with('categoria')->withCount('reservaItems')->orderBy('categoria_id')->orderBy('nombre')->paginate(20),
            'categorias' => Categoria::where('activa', true)->orderBy('nombre')->get(),
            'estados' => EstadoEquipo::cases(),
        ]);
    }

    public function guardarEquipo(EquipoRequest $request): RedirectResponse
    {
        $equipo = Equipo::create($request->safe()->except('imagen'));
        if ($request->hasFile('imagen')) {
            app(ImagenEquipoService::class)->guardar($equipo, $request->file('imagen'));
        }

        return back()->with('ok', "Equipo «{$equipo->nombre}» registrado.");
    }

    public function editarEquipo(Equipo $equipo): View
    {
        return view('admin.editar-equipo', [
            'equipo' => $equipo,
            // Incluye la categoría actual aunque esté inactiva, para no cambiarla sin querer.
            'categorias' => Categoria::where('activa', true)->orWhere('id', $equipo->categoria_id)->orderBy('nombre')->get(),
        ]);
    }

    public function actualizarEquipo(EquipoRequest $request, Equipo $equipo): RedirectResponse
    {
        $equipo->update($request->safe()->except('imagen'));

        return redirect()->route('admin.equipos')->with('ok', "Equipo «{$equipo->nombre}» actualizado.");
    }

    public function cambiarEstadoEquipo(Request $request, Equipo $equipo): RedirectResponse
    {
        $equipo->update($request->validate(['estado' => ['required', Rule::enum(EstadoEquipo::class)]]));

        return back()->with('ok', "«{$equipo->nombre}» ahora está: {$equipo->estado->etiqueta()}.");
    }

    public function subirImagen(Request $request, Equipo $equipo, ImagenEquipoService $imagenes): RedirectResponse
    {
        $request->validate(['imagen' => ['required', ...ImagenEquipoService::REGLAS]], [
            'imagen.required' => 'Elige una foto para «'.$equipo->nombre.'».',
        ]);
        $imagenes->guardar($equipo, $request->file('imagen'));

        return back()->with('ok', "Foto de «{$equipo->nombre}» actualizada.");
    }

    public function quitarImagen(Equipo $equipo, ImagenEquipoService $imagenes): RedirectResponse
    {
        $imagenes->quitar($equipo);

        return back()->with('ok', "Se quitó la foto de «{$equipo->nombre}».");
    }

    public function usuarios(): View
    {
        return view('admin.usuarios', [
            'usuarios' => User::withCount('reservas')->orderBy('rol')->orderBy('name')->paginate(20),
        ]);
    }

    public function bloquear(Request $request, User $usuario): RedirectResponse
    {
        if ($usuario->is($request->user())) {
            return back()->with('error', 'No puedes bloquear tu propia cuenta.');
        }
        $usuario->update(['bloqueado' => ! $usuario->bloqueado]);
        $usuario->tokens()->delete();

        return back()->with('ok', $usuario->bloqueado ? "{$usuario->name} fue bloqueado." : "{$usuario->name} fue desbloqueado.");
    }

    public function reportes(Request $request, ReporteService $reportes): View
    {
        $filtros = $request->validate([
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
        ]);
        $desde = $filtros['desde'] ?? today()->startOfMonth()->toDateString();
        $hasta = $filtros['hasta'] ?? today()->toDateString();

        return view('admin.reportes', [
            'ingresos' => $reportes->ingresos($desde, $hasta),
            'ranking' => $reportes->equiposMasAlquilados(10),
            'retrasadas' => $reportes->retrasadas(),
        ]);
    }
}
