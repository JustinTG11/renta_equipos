<?php

namespace App\Enums;

enum RolUsuario: string
{
    case CLIENTE = 'cliente';
    case EMPLEADO = 'empleado';
    case ADMIN = 'admin';
}
