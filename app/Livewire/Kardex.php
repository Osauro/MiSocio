<?php

namespace App\Livewire;

use App\Models\Kardex as KardexModel;
use App\Models\Producto;
use App\Traits\HasPaginateState;
use App\Traits\RequiresTenant;
use Livewire\Component;
use Livewire\WithPagination;

class Kardex extends Component
{
    use WithPagination, HasPaginateState, RequiresTenant;

    public $search = '';
    public $perPage;
    public $fecha_inicio = null;
    public $fecha_fin = null;
    public $mostrarModalFiltro = false;

    public function mount()
    {
        $this->loadPaginateState('kardex', 7);
    }

    public function limpiarFiltroFechas()
    {
        $this->fecha_inicio = null;
        $this->fecha_fin = null;
        $this->dispatch('sync-global-dates', desde: null, hasta: null);
        $this->resetPage();
    }

    public function abrirModalFiltro()
    {
        $this->mostrarModalFiltro = true;
    }

    public function cerrarModalFiltro()
    {
        $this->mostrarModalFiltro = false;
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatedFechaInicio()
    {
        if ($this->fecha_inicio && !$this->fecha_fin) {
            $this->fecha_fin = now()->format('Y-m-d');
        }
        $this->resetPage();
    }

    public function updatingFechaFin()
    {
        $this->resetPage();
    }

    public function render()
    {
        // El GlobalScope de Kardex filtra automáticamente por tenant
        $kardexQuery = KardexModel::query()
            ->with(['producto' => function($query) {
                $query->withTrashed(); // Mostrar productos eliminados en kardex histórico
            }, 'user']);

        // Filtrar por búsqueda (nombre de producto o código)
        if ($this->search) {
            $kardexQuery->whereHas('producto', function ($query) {
                $query->withTrashed() // Incluir productos eliminados en búsqueda
                    ->where('nombre', 'like', '%' . $this->search . '%')
                    ->orWhere('codigo', 'like', '%' . $this->search . '%');
            });
        }

        // Filtrar por rango de fechas solo si ambas están definidas
        if ($this->fecha_inicio && $this->fecha_fin) {
            $kardexQuery->whereDate('created_at', '>=', $this->fecha_inicio)
                ->whereDate('created_at', '<=', $this->fecha_fin);
        }

        $kardex = $kardexQuery->orderBy('created_at', 'desc')->paginate($this->perPage);

        return view('livewire.kardex', [
            'kardex' => $kardex
        ]);
    }

    public function filtrarPorProducto($productoId)
    {
        $nombre = \App\Models\Producto::find($productoId)?->nombre ?? '';
        // Toggle: si ya está filtrado por este producto, limpiar el search
        if ($this->search === $nombre) {
            $this->search = '';
        } else {
            $this->search = $nombre;
        }
        $this->resetPage();
    }
}
