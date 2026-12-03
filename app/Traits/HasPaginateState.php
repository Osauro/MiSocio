<?php

namespace App\Traits;

use Livewire\Attributes\On;

trait HasPaginateState
{
    /**
     * Lee el número de registros por página guardado en cookie y lo asigna a $this->perPage.
     * La cookie sigue el formato paginateVentas, paginateClientes, etc.
     */
    public function loadPaginateState(string $key, int $default = 12): void
    {
        $cookieName = 'paginate' . ucfirst($key);
        $saved = $_COOKIE[$cookieName] ?? null;

        if ($saved !== null && is_numeric($saved)) {
            $val = (int) $saved;
            if ($val >= 1 && $val <= 200) {
                $this->perPage = $val;
                return;
            }
        }

        $this->perPage = $default;
    }

    /**
     * Carga más registros incrementando la paginación para vistas móviles / retrato.
     */
    public function loadMore(int $step = 10): void
    {
        $actual = (int) ($this->perPage ?? 12);
        $this->perPage = min(2000, ($actual > 0 ? $actual : 12) + max(1, $step));

        if (method_exists($this, 'resetPage')) {
            $this->resetPage();
        }
    }

    /**
     * Sanitiza cambios manuales en perPage y vuelve a la página 1.
     */
    public function updatedPerPage($value): void
    {
        $val = (int) $value;
        if ($val < 1) {
            $val = 1;
        } elseif ($val > 200) {
            $val = 200;
        }
        $this->perPage = $val;

        if (method_exists($this, 'resetPage')) {
            $this->resetPage();
        }
    }

    /**
     * Sincroniza la búsqueda global desde el Topbar Header con el componente activo.
     */
    #[On('global-search')]
    public function onGlobalSearch(string $query = ''): void
    {
        if (property_exists($this, 'search')) {
            if ((string) $this->search === $query) {
                return;
            }
            $this->search = $query;

            if (method_exists($this, 'updatedSearch')) {
                $this->updatedSearch($query);
            } elseif (method_exists($this, 'resetPage')) {
                $this->resetPage();
            }
        } elseif (property_exists($this, 'buscar')) {
            if ((string) $this->buscar === $query) {
                return;
            }
            $this->buscar = $query;

            if (method_exists($this, 'updatedBuscar')) {
                $this->updatedBuscar($query);
            }
        }
    }

    /**
     * Sincroniza el filtro global de fechas desde el Topbar Header con el componente activo.
     */
    #[On('global-date-filter')]
    public function onGlobalDateFilter(?string $desde = null, ?string $hasta = null): void
    {
        if (!property_exists($this, 'fecha_inicio') || !property_exists($this, 'fecha_fin')) {
            return;
        }

        $this->fecha_inicio = ($desde !== null && $desde !== '') ? $desde : null;
        $this->fecha_fin    = ($hasta !== null && $hasta !== '') ? $hasta : null;

        if (method_exists($this, 'resetPage')) {
            $this->resetPage();
        }
    }
}
