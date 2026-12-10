<?php

namespace App\Support;

use App\Models\Empresa;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;

/**
 * La empresa (tenant) de la petición actual. La fija el middleware IdentificarEmpresa
 * leyendo la dirección /e/{slug}. Si no hay empresa (panel de la plataforma o
 * tareas automáticas), las consultas no se filtran.
 */
class EmpresaActual
{
    private ?Empresa $empresa = null;

    public function establecer(?Empresa $empresa): void
    {
        $this->empresa = $empresa;
    }

    /**
     * Fija la empresa para toda la petición: filtra los datos, completa {empresa}
     * en los enlaces (route('dashboard') → /e/{slug}/dashboard) y la pasa a las vistas.
     */
    public function activar(?Empresa $empresa): void
    {
        $this->establecer($empresa);
        View::share('empresaActual', $empresa);

        if ($empresa) {
            URL::defaults(['empresa' => $empresa->slug]);
        }
    }

    public function empresa(): ?Empresa
    {
        return $this->empresa;
    }

    public function id(): ?int
    {
        return $this->empresa?->id;
    }

    public function hay(): bool
    {
        return $this->empresa !== null;
    }

    /**
     * Ejecuta algo "dentro" de una empresa y luego deja todo como estaba.
     * Lo usan los comandos y los correos, que no pasan por el middleware.
     *
     * @template T
     *
     * @param  callable(): T  $accion
     * @return T
     */
    public function durante(Empresa $empresa, callable $accion): mixed
    {
        $anterior = $this->empresa;
        $this->empresa = $empresa;

        try {
            return $accion();
        } finally {
            $this->empresa = $anterior;
        }
    }
}
