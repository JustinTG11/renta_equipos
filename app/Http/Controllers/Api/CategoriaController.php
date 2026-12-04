<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoriaRequest;
use App\Models\Categoria;
use Illuminate\Http\JsonResponse;

/** RF-07 */
class CategoriaController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Categoria::where('activa', true)->withCount('equipos')->orderBy('nombre')->get(),
        ]);
    }

    public function store(CategoriaRequest $request): JsonResponse
    {
        return response()->json(['data' => Categoria::create($request->validated())], 201);
    }

    public function update(CategoriaRequest $request, Categoria $categoria): JsonResponse
    {
        $categoria->update($request->validated());

        return response()->json(['data' => $categoria]);
    }

    /** "Dar de baja" = desactivar, para no perder el historial. */
    public function destroy(Categoria $categoria): JsonResponse
    {
        $categoria->update(['activa' => false]);

        return response()->json(['message' => 'Categoría desactivada.']);
    }
}
