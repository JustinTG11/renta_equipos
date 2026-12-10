<?php

namespace App\Enums;

enum RolUsuario: string
{
    case CLIENTE = 'cliente';
    case EMPLEADO = 'empleado';
    case ADMIN = 'admin';

    // RF-50: administra la plataforma (las empresas). No pertenece a ninguna empresa.
    case SUPERADMIN = 'superadmin';
}
