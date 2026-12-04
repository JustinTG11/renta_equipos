<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Se lanza cuando una operación viola una regla de negocio.
 * Laravel la convierte automáticamente en una respuesta JSON.
 */
class ReglaNegocioException extends RuntimeException
{
    public function __construct(
        string $mensaje,
        private readonly int $status = 409,
        private readonly array $detalle = [],
    ) {
        parent::__construct($mensaje);
    }

    public static function transicionInvalida(string $desde, string $hacia): self
    {
        return new self("No se puede pasar la reserva de {$desde} a {$hacia}.");
    }

    public static function prohibido(string $mensaje): self
    {
        return new self($mensaje, 403);
    }

    /**
     * API: responde JSON con el código HTTP.
     * Pantallas web: vuelve a la página anterior con el mensaje de error.
     */
    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json(array_filter([
                'message' => $this->getMessage(),
                'detalle' => $this->detalle ?: null,
            ]), $this->status);
        }

        $mensaje = $this->getMessage();
        if (! empty($this->detalle['equipos'])) {
            $mensaje .= ' ('.collect($this->detalle['equipos'])->pluck('nombre')->join(', ').')';
        }

        return redirect()->back()->withInput()->with('error', $mensaje);
    }
}
