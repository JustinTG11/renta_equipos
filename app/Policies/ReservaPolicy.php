<?php

namespace App\Policies;

use App\Enums\RolUsuario;
use App\Models\Reserva;
use App\Models\User;

/** RNF-03: un cliente solo puede ver y modificar sus propias reservas. */
class ReservaPolicy
{
    public function view(User $usuario, Reserva $reserva): bool
    {
        return $usuario->esPersonal() || $reserva->cliente_id === $usuario->id;
    }

    public function pagar(User $usuario, Reserva $reserva): bool
    {
        return $reserva->cliente_id === $usuario->id;
    }

    public function cancelar(User $usuario, Reserva $reserva): bool
    {
        return $reserva->cliente_id === $usuario->id || $usuario->tieneRol(RolUsuario::ADMIN);
    }
}
