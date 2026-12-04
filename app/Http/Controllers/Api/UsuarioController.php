<?php

namespace App\Http\Controllers\Api;

use App\Enums\RolUsuario;
use App\Http\Controllers\Controller;
use App\Http\Requests\CrearEmpleadoRequest;
use App\Http\Resources\UsuarioResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/** RF-05: gestión de usuarios (solo administrador). */
class UsuarioController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filtros = $request->validate([
            'rol' => ['nullable', Rule::enum(RolUsuario::class)],
            'con_deuda' => ['nullable', 'boolean'],
        ]);

        return UsuarioResource::collection(
            User::when($filtros['rol'] ?? null, fn ($q, $rol) => $q->where('rol', $rol))
                ->when($request->boolean('con_deuda'), fn ($q) => $q->where('deuda', '>', 0))
                ->orderBy('name')
                ->paginate(15)
        );
    }

    public function store(CrearEmpleadoRequest $request): JsonResponse
    {
        return (new UsuarioResource(User::create($request->validated())))->response()->setStatusCode(201);
    }

    public function bloquear(User $usuario): UsuarioResource
    {
        $usuario->update(['bloqueado' => true]);
        $usuario->tokens()->delete(); // cierra todas sus sesiones

        return new UsuarioResource($usuario);
    }

    public function desbloquear(User $usuario): UsuarioResource
    {
        $usuario->update(['bloqueado' => false]);

        return new UsuarioResource($usuario);
    }
}
