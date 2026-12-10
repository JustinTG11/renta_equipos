<?php

namespace App\Http\Controllers\Web;

use App\Enums\RolUsuario;
use App\Http\Controllers\Controller;
use App\Http\Requests\CrearEmpresaRequest;
use App\Http\Requests\LoginRequest;
use App\Models\Categoria;
use App\Models\Empresa;
use App\Models\User;
use App\Support\EmpresaActual;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * RF-47 y RF-50: la plataforma SaaS. Muestra las empresas y deja al superadministrador
 * crear empresas nuevas o suspenderlas. No pasa por una empresa, así que ve todas.
 */
class PlataformaController extends Controller
{
    public function inicio(): View
    {
        return view('plataforma.inicio', [
            'empresas' => Empresa::where('activa', true)->withCount(['equipos' => fn ($q) => $q->where('estado', 'DISPONIBLE')])->orderBy('id')->get(),
        ]);
    }

    public function mostrarLogin(): View
    {
        return view('plataforma.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        // empresa_id null: solo los usuarios de la plataforma, nunca los de una empresa
        $datos = [...$request->only('email', 'password'), 'empresa_id' => null, 'rol' => RolUsuario::SUPERADMIN->value];

        if (! Auth::attempt($datos)) {
            return back()->withInput($request->only('email'))->with('error', 'Correo o contraseña incorrectos.');
        }

        $request->session()->regenerate();

        return redirect()->route('plataforma.panel');
    }

    public function panel(): View
    {
        return view('plataforma.panel', [
            'empresas' => Empresa::withCount([
                'usuarios as clientes_count' => fn ($q) => $q->where('rol', RolUsuario::CLIENTE),
                'equipos',
                'reservas',
            ])->orderBy('id')->get(),
        ]);
    }

    /** Crea la empresa con su primer administrador y una categoría para empezar. */
    public function crearEmpresa(CrearEmpresaRequest $request, EmpresaActual $actual): RedirectResponse
    {
        $datos = $request->validated();

        $empresa = DB::transaction(function () use ($datos, $actual) {
            $empresa = Empresa::create([
                'nombre' => $datos['nombre'],
                'slug' => $datos['slug'],
                'ruc' => $datos['ruc'],
                'direccion' => $datos['direccion'],
                'lema' => $datos['lema'] ?? null,
                'color' => $datos['color'] ?? '#5b35e0',
            ]);

            // Se crea "dentro" de la empresa nueva: el empresa_id se pone solo
            $actual->durante($empresa, function () use ($datos) {
                User::create([
                    'name' => $datos['admin_nombre'],
                    'cedula' => $datos['admin_cedula'],
                    'email' => $datos['admin_email'],
                    'password' => $datos['admin_password'],
                    'rol' => RolUsuario::ADMIN,
                ]);
                Categoria::create(['nombre' => 'General', 'descripcion' => 'Primera categoría: cámbiala por las tuyas.']);
            });

            return $empresa;
        });

        return redirect()->route('plataforma.panel')
            ->with('ok', "Empresa {$empresa->nombre} creada. Su administrador entra en ".$empresa->url('login'));
    }

    public function cambiarEstado(Empresa $negocio): RedirectResponse
    {
        $negocio->update(['activa' => ! $negocio->activa]);

        return back()->with('ok', $negocio->activa
            ? "{$negocio->nombre} está activa otra vez."
            : "{$negocio->nombre} quedó suspendida: nadie puede entrar a su página hasta que la actives.");
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('plataforma.login');
    }
}
