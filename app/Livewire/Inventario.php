<?php

namespace App\Livewire;

use App\Models\Inventario as InventarioModel;
use App\Models\InventarioItem;
use App\Models\Kardex;
use App\Models\Producto;
use App\Traits\RequiresTenant;
use App\Traits\SweetAlertTrait;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Renderless;
use Livewire\Component;

class Inventario extends Component
{
    use RequiresTenant, SweetAlertTrait;

    protected $listeners = ['cancelarInventario', 'ejecutarFinalizar'];

    public $inventarioId;
    public $inventarioFolio;

    // Items del inventario (array local)
    public $items = [];

    // Confirmación de finalizar
    public $procesando = false;

    public function mount($inventarioId = null)
    {
        if (!$inventarioId) {
            session()->flash('error', 'No se especificó ID de inventario');
            return redirect()->route('inventarios');
        }

        try {
            $inventario = InventarioModel::withoutGlobalScopes()->find($inventarioId);
        } catch (\Exception $e) {
            session()->flash('error', 'El inventario no existe');
            return redirect()->route('inventarios');
        }

        if (!$inventario) {
            session()->flash('error', 'El inventario no existe');
            return redirect()->route('inventarios');
        }

        if ($inventario->estado !== 'Pendiente') {
            session()->flash('error', 'Solo se pueden editar inventarios pendientes');
            return redirect()->route('inventarios');
        }

        if ((int)$inventario->user_id !== (int)Auth::id() && !canManageTenant()) {
            session()->flash('error', 'No tienes permiso para editar este inventario');
            return redirect()->route('inventarios');
        }

        $this->inventarioId    = $inventario->id;
        $this->inventarioFolio = $inventario->numero_folio;
        $this->cargarItems();
    }

    public function cargarItems()
    {
        $dbItems = InventarioItem::where('inventario_id', $this->inventarioId)
            ->with('producto')
            ->get();

        $this->items = $dbItems->map(function ($item) {
            $producto = $item->producto;
            $cantPorMedida = $producto ? ($producto->cantidad ?? 1) : 1;

            // Descomponer stock_sistema en ent/uni para mostrar referencia
            $sysEnt = $cantPorMedida > 1 ? intdiv($item->stock_sistema, $cantPorMedida) : $item->stock_sistema;
            $sysUni = $cantPorMedida > 1 ? ($item->stock_sistema % $cantPorMedida) : 0;

            // Descomponer stock_contado en ent/uni para los inputs
            $cntEnt = $cantPorMedida > 1 ? intdiv($item->stock_contado, $cantPorMedida) : $item->stock_contado;
            $cntUni = $cantPorMedida > 1 ? ($item->stock_contado % $cantPorMedida) : 0;

            // ¿El usuario ya tocó los inputs? Si stock_contado difiere del sistema, sí
            $contado = $item->stock_contado !== $item->stock_sistema || $item->diferencia !== 0;

            return [
                'id'                 => $item->id,
                'producto_id'        => $item->producto_id,
                'nombre'             => $producto ? $producto->nombre : 'Producto',
                'imagen'             => $producto ? ($producto->photo_url ?? null) : null,
                'medida'             => $producto ? $producto->medida : 'u',
                'cantidad_por_medida'=> $cantPorMedida,
                'stock_sistema'      => $item->stock_sistema,
                'sys_ent'            => $sysEnt,
                'sys_uni'            => $sysUni,
                'stock_contado'      => $item->stock_contado,
                'cnt_ent'            => $cntEnt,
                'cnt_uni'            => $cntUni,
                'diferencia'         => $item->diferencia,
                'contado'            => $contado,
                'sistema_cambio'     => false,
            ];
        })->toArray();
    }

    public function actualizarStockContado($itemId, $valor)
    {
        $stockContado = max(0, (int) $valor);

        $itemIndex = collect($this->items)->search(fn($i) => $i['id'] == $itemId);
        if ($itemIndex === false) return;

        $stockSistema = $this->items[$itemIndex]['stock_sistema'];
        $diferencia   = $stockContado - $stockSistema;

        $this->items[$itemIndex]['stock_contado'] = $stockContado;
        $this->items[$itemIndex]['diferencia']    = $diferencia;
        $this->items[$itemIndex]['contado']       = true;

        // Actualizar en BD
        InventarioItem::where('id', $itemId)->update([
            'stock_contado' => $stockContado,
            'diferencia'    => $diferencia,
        ]);
    }

    #[Renderless]
    public function actualizarEntUni($itemId, $ent, $uni)
    {
        $itemIndex = collect($this->items)->search(fn($i) => $i['id'] == $itemId);
        if ($itemIndex === false) return;

        $cantPorMedida = $this->items[$itemIndex]['cantidad_por_medida'];
        $ent = max(0, (int) $ent);
        $uni = max(0, (int) $uni);

        // Carry-over: si las unidades superan la cantidad por medida, incrementar enteros
        if ($cantPorMedida > 1 && $uni >= $cantPorMedida) {
            $ent += intdiv($uni, $cantPorMedida);
            $uni  = $uni % $cantPorMedida;
        }

        // Si la medida es 1, solo usamos ent como stock directo
        $stockContado = $cantPorMedida > 1 ? ($ent * $cantPorMedida + $uni) : $ent;
        $stockSistema = $this->items[$itemIndex]['stock_sistema'];
        $diferencia   = $stockContado - $stockSistema;

        $this->items[$itemIndex]['cnt_ent']      = $ent;
        $this->items[$itemIndex]['cnt_uni']      = $uni;
        $this->items[$itemIndex]['stock_contado']= $stockContado;
        $this->items[$itemIndex]['diferencia']   = $diferencia;
        $this->items[$itemIndex]['contado']      = true;

        InventarioItem::where('id', $itemId)->update([
            'stock_contado' => $stockContado,
            'diferencia'    => $diferencia,
        ]);
    }

    #[Renderless]
    public function actualizarStockSistema()
    {
        $updatedItems = [];

        foreach ($this->items as $index => $item) {
            $producto = Producto::find($item['producto_id']);
            if (!$producto) continue;

            $stockActual   = $producto->stock;
            $cantPorMedida = $producto->cantidad ?? 1;
            $sistemaCambio = $stockActual !== $item['stock_sistema'];

            $sysEnt = $cantPorMedida > 1 ? intdiv($stockActual, $cantPorMedida) : $stockActual;
            $sysUni = $cantPorMedida > 1 ? ($stockActual % $cantPorMedida) : 0;

            // Solo actualizar stock_sistema — nunca tocar stock_contado ni cnt_ent/cnt_uni
            $this->items[$index]['stock_sistema']  = $stockActual;
            $this->items[$index]['sys_ent']        = $sysEnt;
            $this->items[$index]['sys_uni']        = $sysUni;
            $this->items[$index]['diferencia']     = $item['stock_contado'] - $stockActual;
            $this->items[$index]['sistema_cambio'] = $sistemaCambio;

            InventarioItem::where('id', $item['id'])->update([
                'stock_sistema' => $stockActual,
                'diferencia'    => $this->items[$index]['diferencia'],
            ]);

            $updatedItems[] = [
                'id'            => $item['id'],
                'stock_sistema' => $stockActual,
                'diferencia'    => $this->items[$index]['diferencia'],
                'sistemaCambio' => $sistemaCambio,
                'can'           => $cantPorMedida,
                'sysEnt'        => $sysEnt,
                'sysUni'        => $sysUni,
            ];
        }

        $this->dispatch('stock-sistema-actualizado', items: $updatedItems);
        $this->toast('success', 'Stock del sistema actualizado');
    }

    public function cancelarInventario()
    {
        DB::transaction(function () {
            InventarioItem::where('inventario_id', $this->inventarioId)->delete();
            InventarioModel::withoutGlobalScopes()
                ->where('id', $this->inventarioId)
                ->delete();
        });
        return redirect()->route('inventarios');
    }

    public function ejecutarFinalizar($id = null)
    {
        if ($this->procesando) return;

        // Guard contra doble procesamiento: verificar estado actual en BD
        $estadoActual = InventarioModel::withoutGlobalScopes()
            ->where('id', $this->inventarioId)
            ->value('estado');
        if ($estadoActual !== 'Pendiente') {
            return;
        }

        $this->procesando = true;

        try {
            DB::transaction(function () {
                $folio = $this->inventarioFolio;
                $now   = now();

                foreach ($this->items as $item) {
                    $producto = Producto::lockForUpdate()->find($item['producto_id']);
                    if (!$producto) continue;

                    $diferencia     = $item['stock_contado'] - $item['stock_sistema'];
                    $stockAnterior  = $producto->stock;

                    // Ajustar stock al valor contado físicamente
                    $producto->stock         = $item['stock_contado'];
                    $producto->fecha_control = $now; // timestamp completo
                    $producto->save();

                    // Registrar en Kardex solo si hay diferencia
                    if ($diferencia === 0) continue;

                    $tipo  = $diferencia > 0 ? 'sobrante' : 'faltante';
                    $obs   = "Inventario #{$folio} - {$tipo}";

                    $precio = $diferencia > 0 ? $producto->precio_de_compra : $producto->precio_por_mayor;

                    Kardex::create([
                        'tenant_id'  => currentTenantId(),
                        'user_id'    => Auth::id(),
                        'producto_id'=> $producto->id,
                        'entrada'    => $diferencia > 0 ? $diferencia : 0,
                        'salida'     => $diferencia < 0 ? abs($diferencia) : 0,
                        'anterior'   => $stockAnterior,
                        'saldo'      => $producto->stock,
                        'precio'     => $precio,
                        'total'      => round(($precio / ($producto->cantidad ?: 1)) * abs($diferencia), 2),
                        'obs'        => $obs,
                    ]);
                }

                // Marcar inventario como completo
                InventarioModel::withoutGlobalScopes()
                    ->where('id', $this->inventarioId)
                    ->update(['estado' => 'Completo']);
            });

            $this->toast('success', 'Inventario finalizado correctamente');

            $config = \App\Models\TenantConfig::getOrCreateForTenant(currentTenantId());

            // Notificación WhatsApp al grupo/propietario
            try {
                if (!empty($config->greenapi_notif_ventas)) {
                    $inventarioNotif = InventarioModel::withoutGlobalScopes()
                        ->with('user')
                        ->find($this->inventarioId);
                    if ($inventarioNotif) {
                        $itemsNotif = array_map(fn($i) => [
                            'nombre'        => $i['nombre'],
                            'stock_sistema' => $i['stock_sistema'],
                            'stock_contado' => $i['stock_contado'],
                        ], $this->items);
                        app(\App\Services\GreenApiService::class)->notifyInventario($inventarioNotif, $config, $itemsNotif);
                    }
                }
            } catch (\Throwable) {}

            // Imprimir ticket automáticamente vía DS Printer si está configurado
            if ($config->impresion_auto_inventario) {
                $inventarioCompleto = InventarioModel::withoutGlobalScopes()
                    ->with(['user', 'items.producto'])
                    ->find($this->inventarioId);
                if ($inventarioCompleto) {
                    $built = app(\App\Services\DsPrinterService::class)->buildJobInventario($inventarioCompleto, $config);
                    if (!empty($built['ok']) && !empty($built['uri'])) {
                        $this->dispatch('print-agent',
                            uri:        $built['uri'],
                            printer:    $built['printer'] ?? '',
                            paper:      $built['paper'] ?? '80mm',
                            successMsg: 'Inventario #' . ($inventarioCompleto->numero_folio ?? $inventarioCompleto->id) . ' enviado a DS Printer'
                        );
                        $this->dispatch('abrir-ticket-inventario-y-redirigir');
                        return;
                    }
                }
            }

            return redirect()->route('inventarios');
        } catch (\Exception $e) {
            Log::error('Error al finalizar inventario', ['error' => $e->getMessage()]);
            $this->procesando = false;
            $this->toast('error', 'Error al finalizar: ' . $e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.inventario');
    }
}
