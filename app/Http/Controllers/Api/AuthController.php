<?php

namespace App\Http\Controllers\Api;

use App\Enums\MetodoPago;
use App\Enums\RolUsuario;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\PagarDeudaRequest;
use App\Http\Requests\RegistroRequest;
use App\Http\Resources\UsuarioResource;
use App\Models\User;
use App\Services\ReservaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/** Módulo 1: autenticación y perfil (RF-01, RF-02, RF-03, RF-06, RF-28). */
class AuthController extends Controller
{
    public function registro(RegistroRequest $request): JsonResponse
    {
        $usuario = User::create([...$request->validated(), 'rol' => RolUsuario::CLIENTE]);

        return response()->json([
            'usuario' => new UsuarioResource($usuario),
            'token' => $usuario->createToken('api')->plainTextToken,
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $usuario = User::where('email', $request->email)->first();

        if (! $usuario || ! Hash::check($request->password, $usuario->password)) {
            return response()->json(['message' => 'Correo o contraseña incorrectos.'], 401);
        }

        if ($usuario->bloqueado) {
            return response()->json(['message' => 'Tu cuenta está bloqueada. Comunícate con el administrador.'], 403);
        }

        return response()->json([
            'usuario' => new UsuarioResource($usuario),
            'token' => $usuario->createToken('api')->plainTextToken,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Sesión cerrada.']);
    }

    public function perfil(Request $request): UsuarioResource
    {
        return new UsuarioResource($request->user());
    }

    public function pagarDeuda(PagarDeudaRequest $request, ReservaService $servicio): JsonResponse
    {
        $usuario = $servicio->pagarDeuda(
            $request->user(),
            (float) $request->monto,
            MetodoPago::from($request->metodo),
            $request->referencia,
        );

        return response()->json([
            'message' => (float) $usuario->deuda > 0
                ? "Pago registrado. Deuda restante: S/ {$usuario->deuda}"
                : 'Deuda saldada. Ya puedes volver a reservar.',
            'usuario' => new UsuarioResource($usuario),
        ]);
    }
}
