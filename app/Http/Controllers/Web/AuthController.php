<?php

namespace App\Http\Controllers\Web;

use App\Enums\RolUsuario;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegistroRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** Inicio de sesión y registro con sesión de navegador. */
class AuthController extends Controller
{
    public function mostrarLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        if (! Auth::attempt($request->only('email', 'password'), $request->boolean('recordarme'))) {
            return back()->withInput($request->only('email'))->with('error', 'Correo o contraseña incorrectos.');
        }

        if (Auth::user()->bloqueado) {
            Auth::logout();

            return back()->withInput($request->only('email'))->with('error', 'Tu cuenta está bloqueada. Comunícate con el administrador.');
        }

        $request->session()->regenerate();

        // El personal no reserva: si llegó desde un botón "Reservar", va a su panel y no a un error 403.
        if (Auth::user()->esPersonal() && str_contains((string) $request->session()->get('url.intended'), '/reservas/nueva')) {
            $request->session()->forget('url.intended');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function mostrarRegistro(): View
    {
        return view('auth.registro');
    }

    public function registro(RegistroRequest $request): RedirectResponse
    {
        $usuario = User::create([...$request->validated(), 'rol' => RolUsuario::CLIENTE]);
        Auth::login($usuario);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'))->with('ok', '¡Bienvenido! Tu cuenta fue creada.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
