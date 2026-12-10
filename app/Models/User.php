<?php

namespace App\Models;

use App\Enums\RolUsuario;
use App\Models\Concerns\PerteneceAEmpresa;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, PerteneceAEmpresa;

    protected $fillable = ['name', 'cedula', 'telefono', 'email', 'password', 'rol', 'bloqueado', 'deuda'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'rol' => RolUsuario::class,
            'bloqueado' => 'boolean',
            'deuda' => 'decimal:2',
        ];
    }

    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class, 'cliente_id');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class, 'usuario_id');
    }

    /** Los correos .test (Juan, María...) no existen en internet. */
    public function tieneCorreoDePrueba(): bool
    {
        return str_ends_with(strtolower($this->email), '.test');
    }

    /** Laravel usa este correo para las notificaciones (RF-31); con null no se envía nada. */
    public function routeNotificationForMail(): ?string
    {
        return $this->tieneCorreoDePrueba() ? null : $this->email;
    }

    public function tieneRol(RolUsuario ...$roles): bool
    {
        return in_array($this->rol, $roles, true);
    }

    public function esPersonal(): bool
    {
        return $this->tieneRol(RolUsuario::EMPLEADO, RolUsuario::ADMIN);
    }

    /** RN-09 */
    public function puedeReservar(): bool
    {
        return ! $this->bloqueado && (float) $this->deuda <= 0;
    }
}
