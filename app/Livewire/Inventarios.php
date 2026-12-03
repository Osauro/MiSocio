<?php

namespace App\Livewire;

use App\Models\Inventario as InventarioModel;
use App\Models\InventarioItem;
use App\Models\Producto;
use App\Traits\HasPaginateState;
use App\Traits\RequiresTenant;
use App\Traits\SweetAlertTrait;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class Inventarios extends Component
{
    use WithPagination, HasPaginateState, RequiresTenant, SweetAlertTrait;

    public $perPage = 12;

    // Modal de detalles
    public $mostrarModal   = false;
    public $modalData      = [];
    public $modalAllItems  = [];
    public $modalPage      = 1;
    public $modalPerPage   = 8;

    public function mount()
    {
        $this->loadPaginateState('inventarios', 12);
    }

    public function crearInventario()
    {
        // Verificar si ya hay un inventario pendiente
        $pendiente = InventarioModel::where('user_id', Auth::id())
            ->where('tenant_id', currentTenantId())
            ->where('estado', 'Pendiente')
            ->first();

        if ($pendiente) {
            return redirect()->route('inventario', ['inventarioId' => $pendiente->id]);
        }

        $nuevo = InventarioModel::create([
            'tenant_id' => currentTenantId(),
            'user_id'   => Auth::id(),
            'estado'    => 'Pendiente',
        ]);

        // Cargar productos para el inventario según config:
        // 0 = todos, N = N productos con fecha_control más antigua (null primero)
        $config = \App\Models\TenantConfig::getOrCreateForTenant(currentTenantId());
        $limit  = (int) ($config->inventario_items ?? 0);

        $query = Producto::orderByRaw('fecha_control IS NOT NULL, fecha_control ASC');
        if ($limit > 0) {
            $query->limit($limit);
        }
        $productos = $query->get();

        foreach ($productos as $producto) {
            InventarioItem::create([
                'inventario_id' => $nuevo->id,
                'producto_id'   => $producto->id,
                'stock_sistema' => $producto->stock,
                'stock_contado' => $producto->stock,
                'diferencia'    => 0,
            ]);
        }

        return redirect()->route('inventario', ['inventarioId' => $nuevo->id]);
    }

    public function verDetalles($inventarioId)
    {
        $inventario = InventarioModel::with(['user', 'items.producto' => function ($q) {
            $q->withTrashed();
        }])->findOrFail($inventarioId);

        $this->modalData = [
            'folio'  => $inventario->numero_folio,
            'estado' => $inventario->estado,
            'user'   => $inventario->user->name ?? 'N/A',
            'fecha'  => $inventario->created_at->format('d/m/Y H:i'),
        ];

        $this->modalAllItems = $inventario->items->map(function ($item) {
            $producto    = $item->producto;
            $cantidad    = $producto ? ($producto->cantidad ?? 1) : 1;
            $medAbrev    = $producto ? strtolower(substr($producto->medida, 0, 1)) : 'u';
            $precioCosto = $producto ? (float)($producto->precio_de_compra ?? 0) : 0;
            $precioMayor = $producto ? (float)($producto->precio_por_mayor ?? 0) : 0;

            // Helper para formatear stock
            $formatStock = function ($stock) use ($cantidad, $medAbrev) {
                if ($cantidad > 1) {
                    $ent = intdiv($stock, $cantidad);
                    $uni = $stock % $cantidad;
                    if ($ent > 0 && $uni > 0) return $ent . $medAbrev . '-' . $uni . 'u';
                    if ($ent > 0)             return $ent . $medAbrev;
                    return $uni . 'u';
                }
                return $stock . $medAbrev;
            };

            // Diferencia
            $absDif = abs($item->diferencia);
            if ($item->diferencia == 0) {
                $difDisplay = '=';
            } else {
                if ($cantidad > 1) {
                    $difEnt = intdiv($absDif, $cantidad);
                    $difUni = $absDif % $cantidad;
                    if ($difEnt > 0 && $difUni > 0) $difDisplay = $difEnt . $medAbrev . '-' . $difUni . 'u';
                    elseif ($difEnt > 0)             $difDisplay = $difEnt . $medAbrev;
                    else                             $difDisplay = $difUni . 'u';
                } else {
                    $difDisplay = $absDif . $medAbrev;
                }
            }

            // sobrante (entrada) → precio_de_compra, faltante (salida) → precio_por_mayor
            if ($item->diferencia > 0) {
                $precioDisplay = $precioCosto;
            } elseif ($item->diferencia < 0) {
                $precioDisplay = $precioMayor;
            } else {
                $precioDisplay = 0;
            }
            $cantidadesAfectadas = $cantidad > 1 ? ($absDif / $cantidad) : $absDif;
            $total = round($cantidadesAfectadas * $precioDisplay, 2);
            if ($item->diferencia < 0) {
                $total = -$total;
            }

            return [
                'nombre'      => $producto ? $producto->nombre : 'Producto eliminado',
                'sys_display' => $formatStock($item->stock_sistema),
                'cnt_display' => $formatStock($item->stock_contado),
                'dif_display' => $difDisplay,
                'diferencia'  => $item->diferencia,
                'precio'      => $precioDisplay,
                'total'       => $total,
            ];
        })->toArray();

        $this->modalPage  = 1;
        $this->mostrarModal = true;
    }

    public function cerrarModal()
    {
        $this->mostrarModal  = false;
        $this->modalData     = [];
        $this->modalAllItems = [];
        $this->modalPage     = 1;
    }

    public function imprimirTicket($inventarioId)
    {
        $inventario = InventarioModel::with(['user', 'items.producto'])
            ->where('tenant_id', currentTenantId())
            ->findOrFail($inventarioId);

        $config = \App\Models\TenantConfig::getOrCreateForTenant(currentTenantId());
        $built  = app(\App\Services\DsPrinterService::class)->buildJobInventario($inventario, $config);
        if (!empty($built['ok']) && !empty($built['uri'])) {
            $this->dispatch('print-agent',
                uri:        $built['uri'],
                printer:    $built['printer'] ?? '',
                paper:      $built['paper'] ?? '80mm',
                successMsg: 'Inventario #' . ($inventario->numero_folio ?? $inventario->id) . ' enviado a DS Printer'
            );
        } else {
            $this->toast('error', $built['error'] ?? 'No se pudo generar la impresión para DS Printer');
        }
    }

    public function eliminar($inventarioId)
    {
        $inventario = InventarioModel::findOrFail($inventarioId);

        if ($inventario->estado !== 'Pendiente') {
            $this->toast('error', 'Solo se pueden eliminar inventarios pendientes');
            return;
        }

        DB::transaction(function () use ($inventario) {
            $inventario->items()->delete();
            $inventario->delete();
        });

        $this->toast('success', 'Inventario eliminado');
    }

    public function render()
    {
        $inventarios = InventarioModel::with([
            'user',
            'items' => function ($q) {
                $q->with(['producto' => fn($q2) => $q2->withTrashed()]);
            },
        ])
        ->withCount('items')
        ->orderBy('created_at', 'desc')
        ->paginate($this->perPage);

        return view('livewire.inventarios', compact('inventarios'));
    }
}
