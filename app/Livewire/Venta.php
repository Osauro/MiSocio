<?php

namespace App\Livewire;

use App\Models\Venta as VentaModel;
use App\Models\VentaItem;
use App\Models\Producto;
use App\Models\Cliente;
use App\Models\Kardex;
use App\Models\Movimiento;
use App\Models\TenantConfig;
use App\Traits\RequiresTenant;
use App\Traits\SweetAlertTrait;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

class Venta extends Component
{
    use RequiresTenant, SweetAlertTrait;

    public $ventaId;
    public $venta;
    public $buscar = '';
    public $productosEncontrados = [];
    public $items = [];
    public $mostrarBuscador = true;

    // Variables para el flujo de pago
    public $pasoActual = 0; // 0: no iniciado, 1: fecha, 2: cliente, 3: pago
    public $fechaVenta;
    public $buscarCliente = '';
    public $clientesEncontrados = [];
    public $clienteSeleccionado = null;
    public $mostrarFormNuevoCliente = false;
    public $nuevoCliente = [
        'nombre' => '',
        'celular' => '',
        'direccion' => '',
        'nit' => '',
    ];
    public $montoPagoEfectivo = 0;
    public $montoPagoOnline = 0;
    public $saldoCaja = 0;
    public $procesandoPago = false;

    public function mount($ventaId = null)
    {
        Log::info('=== MOUNT VENTA INICIADO ===', [
            'ventaId' => $ventaId,
            'user_id' => Auth::id(),
            'tenant_id' => currentTenantId(),
            'canManageTenant' => canManageTenant()
        ]);

        if (!$ventaId) {
            // Si no viene ID, redirigir a ventas
            Log::error('No se especificó ID de venta');
            session()->flash('error', 'No se especificó ID de venta');
            return redirect()->route('ventas');
        }

        // Cargar la venta
        try {
            $this->venta = VentaModel::withoutGlobalScopes()->find($ventaId);

            if (!$this->venta) {
                Log::error('Venta no encontrada', ['ventaId' => $ventaId]);
                session()->flash('error', 'La venta no existe');
                return redirect()->route('ventas');
            }

            Log::info('Venta encontrada', [
                'venta_id' => $this->venta->id,
                'estado' => $this->venta->estado,
                'user_id' => $this->venta->user_id,
                'tenant_id' => $this->venta->tenant_id
            ]);
        } catch (\Exception $e) {
            Log::error('Error al buscar venta', [
                'ventaId' => $ventaId,
                'error' => $e->getMessage()
            ]);
            session()->flash('error', 'La venta no existe');
            return redirect()->route('ventas');
        }

        // Verificar que esté pendiente
        if ($this->venta->estado !== 'Pendiente') {
            Log::error('Venta no está pendiente', ['estado' => $this->venta->estado]);
            session()->flash('error', 'Solo se pueden editar ventas pendientes');
            return redirect()->route('ventas');
        }

        // Verificar que sea del usuario actual O que el usuario pueda gestionar el tenant
        if ((int)$this->venta->user_id !== (int)Auth::id() && !canManageTenant()) {
            Log::error('Sin permiso para editar venta', [
                'venta_user_id' => $this->venta->user_id,
                'auth_user_id' => Auth::id(),
                'canManageTenant' => canManageTenant()
            ]);
            session()->flash('error', 'No tienes permiso para editar esta venta');
            return redirect()->route('ventas');
        }

        Log::info('=== MOUNT VENTA EXITOSO ===');

        $this->ventaId = $this->venta->id;
        $this->fechaVenta = now()->format('Y-m-d');
        $this->cargarItems();

        // Auto-agregar producto si viene desde la búsqueda de ventas
        if (session()->has('agregar_producto_id')) {
            $productoId = session()->pull('agregar_producto_id');
            $this->agregarProducto($productoId);
        }
    }

    public function cargarItems()
    {
        $ventaItems = VentaItem::where('venta_id', $this->ventaId)
            ->with('producto')
            ->get();

        $this->items = $ventaItems->map(function ($item) {
            $cantidadPorMedida = $item->producto->cantidad ?? 1;
            $enteros = intdiv($item->cantidad, $cantidadPorMedida);
            $unidades = $item->cantidad % $cantidadPorMedida;

            return [
                'id' => $item->id,
                'producto_id' => (int) $item->producto_id,
                'nombre' => $item->producto->nombre ?? 'Producto',
                'imagen' => $item->producto->photo_url ?? null,
                'medida' => $item->producto->medida ?? 'u',
                'stock' => (int) ($item->producto->stock ?? 0),
                'control' => (bool) ($item->producto->control ?? true),
                'cantidad_por_medida' => $cantidadPorMedida,
                'enteros' => $enteros,
                'unidades' => $unidades,
                'precio' => $item->precio, // Usar precio guardado en BD
                'subtotal' => $item->subtotal,
            ];
        })->toArray();
    }

    /**
     * Redondeo personalizado para subtotales:
     * - Decimales < 0.50 se redondean a .50
     * - Decimales >= 0.50 se redondean al siguiente entero
     * Solo permite valores con .00 o .50
     */
    private function redondearSubtotal($valor)
    {
        $entero = floor($valor);
        $decimal = $valor - $entero;

        if ($decimal == 0) {
            return $valor; // Ya es .00
        } elseif ($decimal <= 0.50) {
            return $entero + 0.50; // Redondear a .50
        } else {
            return $entero + 1.00; // Redondear al siguiente entero
        }
    }

    /**
     * Calcular stock comprometido en otras ventas pendientes
     */
    private function calcularStockComprometido($productoId)
    {
        // Sumar cantidades del producto en todas las ventas pendientes excepto la actual
        return VentaItem::whereHas('venta', function($query) {
            $query->where('estado', 'Pendiente')
                  ->where('id', '!=', $this->ventaId);
        })
        ->where('producto_id', $productoId)
        ->sum('cantidad');
    }

    /**
     * Formatear cantidad a formato amigable (cajas y unidades)
     */
    private function formatearCantidad($cantidad, $producto)
    {
        if ($cantidad == 0) {
            return '0';
        }

        $cantidadPorMedida = $producto->cantidad ?? 1;
        $medida = $producto->medida ?? 'u';

        if ($cantidadPorMedida <= 1) {
            return intval($cantidad) . strtolower(substr($medida, 0, 1));
        }

        $cajas = floor($cantidad / $cantidadPorMedida);
        $unidades = $cantidad % $cantidadPorMedida;
        $medidaAbrev = strtolower(substr($medida, 0, 1));

        if ($cajas > 0 && $unidades > 0) {
            return "{$cajas}{$medidaAbrev} - {$unidades}u";
        } elseif ($cajas > 0) {
            return "{$cajas}{$medidaAbrev}";
        } else {
            return "{$unidades}u";
        }
    }

    public function updatedBuscar()
    {
        if (strlen($this->buscar) >= 2) {
            $this->productosEncontrados = Producto::where('nombre', 'like', '%' . $this->buscar . '%')
                ->orWhere('codigo', 'like', '%' . $this->buscar . '%')
                ->orWhereHas('tags', function ($query) {
                    $query->where('nombre', 'like', '%' . $this->buscar . '%');
                })
                        ->limit(10)
                ->get()
                ->map(function ($producto) {
                    $cantidadPorMedida = ventasSoloUnidad() ? 1 : ($producto->cantidad ?? 1);

                    // Calcular stock real disponible (stock - comprometido)
                    $stockComprometido = comprasHabilitados() ? $this->calcularStockComprometido($producto->id) : 0;
                    $stockDisponible = $producto->stock - $stockComprometido;

                    // Formatear stock disponible
                    if ($cantidadPorMedida > 1) {
                        $enteros = intdiv($stockDisponible, $cantidadPorMedida);
                        $unidades = $stockDisponible % $cantidadPorMedida;
                        $medidaAbrev = strtolower(substr($producto->medida ?? 'u', 0, 1));
                        $stockFormateado = $enteros . $medidaAbrev . ($unidades > 0 ? ' - ' . $unidades . 'u' : '');
                    } else {
                        $stockFormateado = $stockDisponible . 'u';
                    }

                    return [
                        'id' => $producto->id,
                        'nombre' => $producto->nombre,
                        'codigo' => $producto->codigo,
                        'imagen' => $producto->photo_url,
                        'stock' => comprasHabilitados() ? $stockDisponible : PHP_INT_MAX,
                        'stock_formateado' => $stockFormateado,
                        'precio_por_menor' => $producto->precio_por_menor,
                        'precio_por_mayor' => $producto->precio_por_mayor,
                        'medida' => $producto->medida ?? 'u',
                        'cantidad' => $cantidadPorMedida,
                    ];
                })
                ->toArray();

            // Auto-agregar si solo hay 1 resultado con stock disponible
            if (count($this->productosEncontrados) === 1) {
                $unico = $this->productosEncontrados[0];
                if ($unico['stock'] > 0) {
                    $this->agregarProducto($unico['id']);
                    $this->buscar = '';
                    $this->productosEncontrados = [];
                    $this->dispatch('clear-global-search');
                }
            }
        } else {
            $this->productosEncontrados = [];
        }
    }

    #[On('global-search')]
    public function onGlobalSearch(string $query = ''): void
    {
        if ((string) $this->buscar === $query && strlen(trim($query)) < 2) {
            return;
        }
        $this->buscar = $query;
        $this->updatedBuscar();
    }

    public function agregarProducto($productoId)
    {
        $producto = Producto::findOrFail($productoId);

        // Verificar contra la BD (no sólo el array en memoria) para evitar race conditions
        // de Livewire donde dos requests concurrentes parten del mismo snapshot y ambos
        // pasan la verificación en memoria, creando filas duplicadas en venta_items.
        $itemEnBD = VentaItem::where('venta_id', $this->ventaId)
            ->where('producto_id', $productoId)
            ->first();

        if ($itemEnBD !== null) {
            // Ya existe en BD: recargar estado desde BD y sumar 1 unidad
            $this->cargarItems();
            $indexExistente = collect($this->items)->search(fn($item) => (int)$item['producto_id'] === (int)$productoId);
            if ($indexExistente !== false) {
                $this->items[$indexExistente]['unidades'] += 1;
                $this->actualizarItem($indexExistente);
            }
            $this->buscar = '';
            $this->productosEncontrados = [];
            $this->dispatch('clear-global-search');
            $this->dispatch('focusBuscador');
            $this->dispatch('actualizar-badge-venta');
            return;
        }

        $cantidadPorMedida = $producto->cantidad ?? 1;

        // Si modo solo unidad, tratar todo como 1 unidad al precio menor
        if (ventasSoloUnidad()) {
            $cantidadInicial = 1;
            $precioVenta = $producto->precio_por_menor;
            $subtotalInicial = $this->redondearSubtotal($precioVenta);
            $precioCompra = $producto->precio_de_compra;
            $beneficio = $precioVenta - $precioCompra;

            $ventaItem = VentaItem::create([
                'venta_id'     => $this->ventaId,
                'producto_id'  => $productoId,
                'cantidad'     => $cantidadInicial,
                'precio_compra'=> $precioCompra,
                'precio'       => $precioVenta,
                'beneficio'    => $beneficio,
                'subtotal'     => $subtotalInicial,
            ]);

            $this->items[] = [
                'id'                => $ventaItem->id,
                'producto_id'       => (int) $productoId,
                'nombre'            => $producto->nombre,
                'imagen'            => $producto->photo_url,
                'medida'            => 'u',
                'stock'             => (int) ($producto->stock ?? 0),
                'control'           => (bool) ($producto->control ?? true),
                'cantidad_por_medida' => 1,
                'enteros'           => 0,
                'unidades'          => 1,
                'precio'            => $precioVenta,
                'subtotal'          => $subtotalInicial,
            ];

            $this->buscar = '';
            $this->productosEncontrados = [];
            $this->dispatch('clear-global-search');
            $this->dispatch('focusBuscador');
            $this->dispatch('actualizar-badge-venta');
            return;
        }

        // Si compras/stock está deshabilitado, agregar sin verificar stock
        if (!comprasHabilitados()) {
            $entrerosInicial = 1;
            $unidadesInicial = 0;
            $cantidadInicial = $cantidadPorMedida;
            $precioVenta = $producto->precio_por_mayor;
            $subtotalInicial = $this->redondearSubtotal($precioVenta);
            $precioCompra = $producto->precio_de_compra;
            $beneficio = (($precioVenta / $cantidadPorMedida) - ($precioCompra / $cantidadPorMedida)) * $cantidadInicial;

            $ventaItem = VentaItem::create([
                'venta_id' => $this->ventaId,
                'producto_id' => $productoId,
                'cantidad' => $cantidadInicial,
                'precio_compra' => $precioCompra,
                'precio' => $precioVenta,
                'beneficio' => $beneficio,
                'subtotal' => $subtotalInicial,
            ]);

            $this->items[] = [
                'id' => $ventaItem->id,
                'producto_id' => (int) $productoId,
                'nombre' => $producto->nombre,
                'imagen' => $producto->photo_url,
                'medida' => $producto->medida ?? 'u',
                'stock' => (int) ($producto->stock ?? 0),
                'control' => (bool) ($producto->control ?? true),
                'cantidad_por_medida' => $cantidadPorMedida,
                'enteros' => $entrerosInicial,
                'unidades' => $unidadesInicial,
                'precio' => $precioVenta,
                'subtotal' => $subtotalInicial,
            ];

            $this->buscar = '';
            $this->productosEncontrados = [];
            $this->dispatch('clear-global-search');
            $this->dispatch('focusBuscador');
            $this->dispatch('actualizar-badge-venta');
            return;
        }

        // Validar stock disponible considerando stock comprometido
        $stockComprometido = $this->calcularStockComprometido($productoId);
        $stockDisponible = $producto->stock - $stockComprometido;

        if ($stockDisponible <= 0) {
            $this->toast('error', 'No hay stock disponible');
            return;
        }

        // Determinar cantidad inicial según stock disponible
        $entrerosInicial = 0;
        $unidadesInicial = 0;
        $precioVenta = 0;
        $cantidadInicial = 0;
        $subtotalInicial = 0;

        if ($stockDisponible >= $cantidadPorMedida) {
            // Hay suficiente stock para 1 paquete completo
            if (ventasIniciarUnidad()) {
                // Config: iniciar con 1 unidad
                $entrerosInicial = 0;
                $unidadesInicial = 1;
                $cantidadInicial = 1;
                // precio almacenado = equivalente paquete (precio_por_menor × cantidadPorMedida)
                // subtotal = precio_por_menor × cantidadInicial (precio real por 1 unidad)
                $precioVenta = $producto->precio_por_menor * $cantidadPorMedida;
                $subtotalInicial = $this->redondearSubtotal($producto->precio_por_menor);
            } else {
                // Por defecto: iniciar con 1 entero (paquete)
                $entrerosInicial = 1;
                $unidadesInicial = 0;
                $cantidadInicial = $cantidadPorMedida;
                $precioVenta = $producto->precio_por_mayor;
                $subtotalInicial = $this->redondearSubtotal($precioVenta);
            }
        } else {
            // Solo hay unidades sueltas - Venta por menor
            $entrerosInicial = 0;
            $unidadesInicial = $stockDisponible;
            $cantidadInicial = $stockDisponible;
            $precioVenta = $producto->precio_por_menor * $cantidadPorMedida;
            $subtotalInicial = $this->redondearSubtotal($stockDisponible * $producto->precio_por_menor);
        }

        // Guardar precio de compra del producto y calcular beneficio
        $precioCompra = $producto->precio_de_compra;
        $beneficio = (($precioVenta / $cantidadPorMedida) - ($precioCompra / $cantidadPorMedida)) * $cantidadInicial;

        // Crear el item en la base de datos
        $ventaItem = VentaItem::create([
            'venta_id' => $this->ventaId,
            'producto_id' => $productoId,
            'cantidad' => $cantidadInicial,
            'precio_compra' => $precioCompra,
            'precio' => $precioVenta,
            'beneficio' => $beneficio,
            'subtotal' => $subtotalInicial,
        ]);

        // Agregar al array de items
        $this->items[] = [
            'id' => $ventaItem->id,
            'producto_id' => (int) $productoId,
            'nombre' => $producto->nombre,
            'imagen' => $producto->photo_url,
            'medida' => $producto->medida ?? 'u',
            'stock' => (int) ($producto->stock ?? 0),
            'control' => (bool) ($producto->control ?? true),
            'cantidad_por_medida' => $cantidadPorMedida,
            'enteros' => $entrerosInicial,
            'unidades' => $unidadesInicial,
            'precio' => $precioVenta,
            'subtotal' => $subtotalInicial,
        ];

        $this->buscar = '';
        $this->productosEncontrados = [];
        $this->dispatch('clear-global-search');

        // Devolver el foco al buscador global del header
        $this->dispatch('focusBuscador');

        // Emitir evento al navegador para actualizar badge
        $this->dispatch('actualizar-badge-venta');
    }

    public function actualizarItem($index)
    {
        $item = $this->items[$index];

        // Validar que enteros y unidades no sean negativos
        $this->items[$index]['enteros'] = max(0, intval($item['enteros']));
        $this->items[$index]['unidades'] = max(0, intval($item['unidades']));

        // Convertir automáticamente unidades a enteros si es necesario
        if ($this->items[$index]['unidades'] >= $item['cantidad_por_medida']) {
            $enterosAdicionales = intdiv($this->items[$index]['unidades'], $item['cantidad_por_medida']);
            $this->items[$index]['enteros'] += $enterosAdicionales;
            $this->items[$index]['unidades'] = $this->items[$index]['unidades'] % $item['cantidad_por_medida'];
        }

        // Validar stock disponible
        $producto = Producto::find($item['producto_id']);

        // Si compras/stock está deshabilitado, omitir validación de stock
        if (ventasSoloUnidad()) {
            // Modo solo unidad: solo unidades, precio menor
            $this->items[$index]['enteros'] = 0;
            $cantidadTotal = $this->items[$index]['unidades'];
            $subtotalCalculado = $cantidadTotal * $producto->precio_por_menor;
            $this->items[$index]['precio'] = $producto->precio_por_menor;
            $this->items[$index]['subtotal'] = $this->redondearSubtotal($subtotalCalculado);
            $precioCompra = $producto->precio_de_compra;
            $beneficio = ($producto->precio_por_menor - $precioCompra) * $cantidadTotal;
            VentaItem::find($item['id'])->update([
                'cantidad'      => $cantidadTotal,
                'precio_compra' => $precioCompra,
                'precio'        => $this->items[$index]['precio'],
                'beneficio'     => $beneficio,
                'subtotal'      => $this->items[$index]['subtotal'],
            ]);
            $this->actualizarTotales();
            return;
        } elseif (!comprasHabilitados()) {
            $cantidadTotal = ($this->items[$index]['enteros'] * $item['cantidad_por_medida']) + $this->items[$index]['unidades'];
        } else {
        // Calcular stock comprometido en otras ventas pendientes
        $stockComprometido = $this->calcularStockComprometido($item['producto_id']);
        $stockDisponible = $producto->stock - $stockComprometido;

        // cantidad = (enteros * producto.cantidad) + unidades
        $cantidadTotal = ($this->items[$index]['enteros'] * $item['cantidad_por_medida']) + $this->items[$index]['unidades'];

        if ($cantidadTotal > $stockDisponible) {
            $stockDisponibleFormateado = $this->formatearCantidad($stockDisponible, $producto);
            $stockComprometidoFormateado = $this->formatearCantidad($stockComprometido, $producto);
            $this->toast('error', 'Stock insuficiente. Disponible: ' . $stockDisponibleFormateado . ' (Comprometido: ' . $stockComprometidoFormateado . ')');
            // Ajustar a stock disponible
            $this->items[$index]['enteros'] = intdiv($stockDisponible, $item['cantidad_por_medida']);
            $this->items[$index]['unidades'] = $stockDisponible % $item['cantidad_por_medida'];
            $cantidadTotal = $stockDisponible;
        }
        }

        // Determinar qué precio usar según si hay enteros o solo unidades
        $enteros = $this->items[$index]['enteros'];
        $unidades = $this->items[$index]['unidades'];
        $cantidadPorMedida = $item['cantidad_por_medida'] > 0 ? $item['cantidad_por_medida'] : 1;

        // Calcular subtotal basado en enteros y unidades
        $subtotalCalculado = 0;

        if ($enteros > 0) {
            // Hay enteros (cajas/paquetes) - Venta por mayor
            $subtotalCalculado = $enteros * $producto->precio_por_mayor;

            // Si también hay unidades sueltas, agregarlas al precio por menor
            if ($unidades > 0) {
                $subtotalCalculado += $unidades * $producto->precio_por_menor;
            }

            // Mostrar precio por mayor
            $this->items[$index]['precio'] = $producto->precio_por_mayor;
        } else if ($unidades > 0) {
            // Solo hay unidades sueltas - Venta por menor
            $subtotalCalculado = $unidades * $producto->precio_por_menor;

            // Mostrar precio por menor * cantidad del paquete
            $this->items[$index]['precio'] = $producto->precio_por_menor * $cantidadPorMedida;
        }

        $this->items[$index]['subtotal'] = $this->redondearSubtotal($subtotalCalculado);

        // Guardar precio de compra del producto y calcular beneficio
        // beneficio = ((precio / producto.cantidad) - (precio_compra / producto.cantidad)) * cantidad
        $precioCompra = $producto->precio_de_compra;
        $beneficio = (($this->items[$index]['precio'] / $cantidadPorMedida) - ($precioCompra / $cantidadPorMedida)) * $cantidadTotal;

        // Actualizar en base de datos
        VentaItem::find($item['id'])->update([
            'cantidad' => $cantidadTotal,
            'precio_compra' => $precioCompra,
            'precio' => $this->items[$index]['precio'],
            'beneficio' => $beneficio,
            'subtotal' => $this->items[$index]['subtotal'],
        ]);

        $this->actualizarTotales();
    }

    public function actualizarSubtotal($index)
    {
        $item = $this->items[$index];

        // Obtener producto de la base de datos
        $producto = Producto::find($item['producto_id']);

        // cantidad = (enteros * producto.cantidad) + unidades
        $enteros = $item['enteros'];
        $unidades = $item['unidades'];
        $cantidadTotal = ($enteros * $item['cantidad_por_medida']) + $unidades;
        $cantidadPorMedida = $item['cantidad_por_medida'] > 0 ? $item['cantidad_por_medida'] : 1;

        if ($cantidadTotal > 0) {
            // Aplicar redondeo al subtotal modificado manualmente
            $this->items[$index]['subtotal'] = $this->redondearSubtotal($item['subtotal']);

            // Recalcular precio basado en el subtotal
            // Precio = (subtotal / cantidadTotal) * cantidad_por_medida
            $this->items[$index]['precio'] = round(($this->items[$index]['subtotal'] / $cantidadTotal) * $cantidadPorMedida, 2);

            // Validar precio mínimo: no puede ser menor al precio de compra
            $precioCompra = $producto->precio_de_compra;
            if ($this->items[$index]['precio'] < $precioCompra) {
                $this->items[$index]['precio'] = $precioCompra;
                // Recalcular subtotal con el precio mínimo
                $subtotalMinimo = ($precioCompra / $cantidadPorMedida) * $cantidadTotal;
                $this->items[$index]['subtotal'] = $this->redondearSubtotal($subtotalMinimo);
                $this->toast('warning', 'El precio no puede ser menor al precio de compra (Bs. ' . number_format($precioCompra, 2) . '). Se ajustó automáticamente.');
            }
        } else {
            $this->items[$index]['subtotal'] = 0;
            $this->items[$index]['precio'] = 0;
        }

        // Guardar precio de compra del producto y calcular beneficio
        $precioCompra = $producto->precio_de_compra;
        $beneficio = (($this->items[$index]['precio'] / $cantidadPorMedida) - ($precioCompra / $cantidadPorMedida)) * $cantidadTotal;

        VentaItem::find($item['id'])->update([
            'precio_compra' => $precioCompra,
            'precio' => $this->items[$index]['precio'],
            'beneficio' => $beneficio,
            'subtotal' => $this->items[$index]['subtotal'],
        ]);

        $this->actualizarTotales();
    }

    public function actualizarPrecio($index)
    {
        $item = $this->items[$index];

        // Obtener producto de la base de datos
        $producto = Producto::find($item['producto_id']);

        // cantidad = (enteros * producto.cantidad) + unidades
        $enteros = $item['enteros'];
        $unidades = $item['unidades'];
        $cantidadTotal = ($enteros * $item['cantidad_por_medida']) + $unidades;
        $cantidadPorMedida = $item['cantidad_por_medida'] > 0 ? $item['cantidad_por_medida'] : 1;

        // Validar precio mínimo: no puede ser menor al precio de compra
        $precioCompra = $producto->precio_de_compra;
        if ($this->items[$index]['precio'] < $precioCompra) {
            $this->items[$index]['precio'] = $precioCompra;
            $this->toast('warning', 'El precio no puede ser menor al precio de compra (Bs. ' . number_format($precioCompra, 2) . '). Se ajustó automáticamente.');
        }

        if ($cantidadTotal > 0) {
            // Recalcular subtotal basado en el precio
            if ($enteros > 0) {
                // Venta por mayor: subtotal = enteros * precio + unidades * precio_por_menor
                $subtotalCalculado = $enteros * $this->items[$index]['precio'];
                if ($unidades > 0) {
                    $subtotalCalculado += $unidades * $producto->precio_por_menor;
                }
            } else {
                // Venta por menor: subtotal = unidades * (precio / cantidad_por_medida)
                $subtotalCalculado = $unidades * ($this->items[$index]['precio'] / $cantidadPorMedida);
            }

            $this->items[$index]['subtotal'] = $this->redondearSubtotal($subtotalCalculado);
        } else {
            $this->items[$index]['subtotal'] = 0;
        }

        // Guardar precio de compra del producto y calcular beneficio
        $precioCompra = $producto->precio_de_compra;
        $beneficio = (($this->items[$index]['precio'] / $cantidadPorMedida) - ($precioCompra / $cantidadPorMedida)) * $cantidadTotal;

        VentaItem::find($item['id'])->update([
            'precio_compra' => $precioCompra,
            'precio' => $this->items[$index]['precio'],
            'beneficio' => $beneficio,
            'subtotal' => $this->items[$index]['subtotal'],
        ]);

        $this->actualizarTotales();
    }

    public function actualizarTotales()
    {
        // Los totales se calculan reactivamente con el método #[Computed]
    }

    public function confirmEliminarItem($index)
    {
        $item = $this->items[$index];
        $this->confirmDelete(
            $item['id'],
            '¿Eliminar producto?',
            '¿Estás seguro de eliminar ' . $item['nombre'] . ' del carrito?',
            'eliminarItem'
        );
    }

    #[On('eliminarItem')]
    public function eliminarItem($id)
    {
        $item = VentaItem::find($id);
        if ($item) {
            $item->delete();
            $this->cargarItems();
            $this->actualizarTotales();
            $this->toast('success', 'Producto eliminado del carrito');

            // Emitir evento al navegador para actualizar badge
            $this->dispatch('actualizar-badge-venta');

            // Devolver el foco al buscador
            $this->dispatch('focusBuscador');
        }
    }

    // ==================== BOTONES Y FLUJO DE PAGO ====================

    public function cancelarVenta()
    {
        $this->confirmDelete(
            $this->ventaId,
            '¿Cancelar venta?',
            '¿Estás seguro de cancelar esta venta? Se eliminarán todos los productos del carrito.',
            'ejecutarCancelarVenta'
        );
    }

    #[On('ejecutarCancelarVenta')]
    public function ejecutarCancelarVenta($id)
    {
        try {
            $venta = VentaModel::findOrFail($id);

            // Eliminar items
            VentaItem::where('venta_id', $id)->delete();

            // Eliminar venta
            $venta->delete();

            $this->toast('success', 'Venta cancelada exitosamente');

            // Redirigir a la lista de ventas
            return redirect()->route('ventas');
        } catch (\Exception $e) {
            Log::error('Error al cancelar venta: ' . $e->getMessage());
            $this->toast('error', 'Error al cancelar la venta');
        }
    }

    public function iniciarCompletarVenta()
    {
        // Verificar que haya items
        if (count($this->items) === 0) {
            $this->toast('warning', 'Debe agregar al menos un producto');
            return;
        }

        // Verificar que todos los items tengan cantidad > 0
        $sinCantidad = collect($this->items)->filter(function ($item) {
            return ($item['enteros'] * $item['cantidad_por_medida'] + $item['unidades']) === 0;
        });

        if ($sinCantidad->count() > 0) {
            $this->toast('warning', 'Todos los productos deben tener cantidad mayor a 0');
            return;
        }

        $this->pasoActual = 1;
    }

    public function avanzarPaso1()
    {
        $this->pasoActual = 2;
    }

    public function pagoRapido()
    {
        // Sin cliente, efectivo total, saltar directo a procesar
        $this->clienteSeleccionado = null;
        $this->obtenerSaldoCaja();
        $total = round(collect($this->items)->sum('subtotal'), 2);
        $this->montoPagoEfectivo = $total;
        $this->montoPagoOnline = 0;
        $this->procesarPago();
    }

    public function updatedBuscarCliente()
    {
        if (strlen($this->buscarCliente) == 0) {
            $this->clientesEncontrados = [];
            $this->mostrarFormNuevoCliente = false;
            return;
        }

        // Si es un número de 8 dígitos, buscar por celular
        if (is_numeric($this->buscarCliente) && strlen($this->buscarCliente) == 8) {
            $this->clientesEncontrados = Cliente::where('celular', $this->buscarCliente)->get()->toArray();

            if (count($this->clientesEncontrados) == 0) {
                $this->mostrarFormNuevoCliente = true;
                $this->nuevoCliente['celular'] = $this->buscarCliente;
            } else {
                $this->mostrarFormNuevoCliente = false;

                // Si hay exactamente 1 resultado, seleccionarlo automáticamente
                if (count($this->clientesEncontrados) === 1) {
                    $this->seleccionarCliente($this->clientesEncontrados[0]['id']);
                }
            }
        } else {
            // Búsqueda por nombre
            $this->clientesEncontrados = Cliente::where('nombre', 'like', '%' . $this->buscarCliente . '%')
                ->limit(10)
                ->get()
                ->toArray();

            $this->mostrarFormNuevoCliente = false;

            // Si hay exactamente 1 resultado, seleccionarlo automáticamente
            if (count($this->clientesEncontrados) === 1) {
                $this->seleccionarCliente($this->clientesEncontrados[0]['id']);
            }
        }
    }

    public function seleccionarCliente($clienteId)
    {
        $this->clienteSeleccionado = $clienteId;

        // Obtener saldo de caja
        $this->obtenerSaldoCaja();

        // Avanzar a paso 3: pago
        $this->pasoActual = 3;
        $total = round(collect($this->items)->sum('subtotal'), 2);
        $this->montoPagoEfectivo = $total; // Por defecto el monto total en efectivo
        $this->montoPagoOnline = 0;
    }

    public function mostrarFormAgregarCliente()
    {
        $this->mostrarFormNuevoCliente = true;
        $this->clientesEncontrados = [];
    }

    public function crearYSeleccionarCliente()
    {
        $this->validate([
            'nuevoCliente.nombre' => 'required|string|max:255',
            'nuevoCliente.celular' => 'nullable|string|max:20',
            'nuevoCliente.direccion' => 'nullable|string|max:255',
            'nuevoCliente.nit' => 'nullable|string|max:50',
        ]);

        try {
            $cliente = Cliente::create([
                'tenant_id' => currentTenantId(),
                'nombre' => $this->nuevoCliente['nombre'],
                'celular' => $this->nuevoCliente['celular'],
                'direccion' => $this->nuevoCliente['direccion'],
                'nit' => $this->nuevoCliente['nit'],
            ]);

            $this->toast('success', 'Cliente creado exitosamente');
            $this->seleccionarCliente($cliente->id);
        } catch (\Exception $e) {
            Log::error('Error al crear cliente: ' . $e->getMessage());
            $this->toast('error', 'Error al crear cliente');
        }
    }

    public function avanzarPaso2SinCliente()
    {
        // Continuar sin cliente
        $this->clienteSeleccionado = null;

        // Obtener saldo de caja
        $this->obtenerSaldoCaja();

        // Avanzar a paso 3: pago
        $this->pasoActual = 3;
        $total = round(collect($this->items)->sum('subtotal'), 2);
        $this->montoPagoEfectivo = $total; // Por defecto el monto total en efectivo
        $this->montoPagoOnline = 0;
    }

    public function obtenerSaldoCaja()
    {
        $ultimoMovimiento = Movimiento::latest()->first();
        $this->saldoCaja = $ultimoMovimiento ? $ultimoMovimiento->saldo : 0;
    }

    public function updatedMontoPagoEfectivo()
    {
        // Convertir string vacío a 0
        if ($this->montoPagoEfectivo === '' || $this->montoPagoEfectivo === null) {
            $this->montoPagoEfectivo = 0;
        }
    }

    public function updatedMontoPagoOnline()
    {
        // Convertir string vacío a 0
        if ($this->montoPagoOnline === '' || $this->montoPagoOnline === null) {
            $this->montoPagoOnline = 0;
        }
    }

    public function procesarPago()
    {
        // Asegurar valores válidos
        $this->montoPagoEfectivo = max(0, floatval($this->montoPagoEfectivo));
        $this->montoPagoOnline = max(0, floatval($this->montoPagoOnline));

        $total = round(collect($this->items)->sum('subtotal'), 2);
        $totalPagado = round($this->montoPagoEfectivo + $this->montoPagoOnline, 2);
        $cambio = 0;

        // Validar monto
        if ($totalPagado > $total) {
            // Si se paga de más, hay cambio
            $cambio = $totalPagado - $total;
        } elseif ($totalPagado < $total) {
            // Si se paga menos, debe tener cliente para crédito
            if ($this->clienteSeleccionado === null) {
                $this->toast('error', 'Debe seleccionar un cliente para vender a crédito');
                $this->pasoActual = 2;
                return;
            }
        }

        // Solo verificar fondos si hay cambio a entregar
        if ($cambio > 0) {
            $this->obtenerSaldoCaja();

            if ($this->saldoCaja < $cambio) {
                $this->toast('error', 'Fondos insuficientes para dar cambio.<br>Saldo: Bs. ' . number_format($this->saldoCaja, 2) . '<br>Cambio: Bs. ' . number_format($cambio, 2));
                return;
            }
        }

        // Mostrar spinner de procesando
        $this->procesandoPago = true;

        // Procesar el pago
        $this->finalizarVenta();
    }

    public function retrocederPaso()
    {
        if ($this->pasoActual > 0) {
            $this->pasoActual--;

            // Limpiar datos según el paso
            if ($this->pasoActual === 1) {
                $this->clienteSeleccionado = null;
                $this->mostrarFormNuevoCliente = false;
            } elseif ($this->pasoActual === 2) {
                // Limpiar datos de pago
                $this->montoPagoEfectivo = 0;
                $this->montoPagoOnline = 0;
                $this->procesandoPago = false;
            }
        }
    }

    public function finalizarVenta()
    {
        try {
            DB::beginTransaction();

            // Guard contra doble procesamiento: recargar la venta desde BD
            $this->venta = VentaModel::withoutGlobalScopes()->find($this->ventaId);
            if (!$this->venta || $this->venta->estado !== 'Pendiente') {
                DB::rollBack();
                return;
            }

            $total = collect($this->items)->sum('subtotal');

            // Obtener el nombre del cliente si existe
            $nombreCliente = null;
            if ($this->clienteSeleccionado) {
                $cliente = Cliente::find($this->clienteSeleccionado);
                $nombreCliente = $cliente ? $cliente->nombre : null;
            }

            // Determinar efectivo, online y crédito
            $efectivoOriginal = $this->montoPagoEfectivo; // Guardar para el detalle
            $efectivo = $this->montoPagoEfectivo;
            $online = $this->montoPagoOnline;
            $totalPagado = $efectivo + $online;
            $cambio = 0;
            $credito = 0;

            if ($totalPagado > $total) {
                // Hay cambio (solo si se pagó en efectivo)
                $cambio = $totalPagado - $total;
                $efectivo = $efectivo - $cambio; // Ajustar efectivo para guardar en BD
            } elseif ($totalPagado < $total) {
                // Hay crédito
                $credito = $total - $totalPagado;
            }

            // Actualizar la venta
            $this->venta->update([
                'cliente_id' => $this->clienteSeleccionado,
                'estado' => 'Completo',
                'efectivo' => round($efectivo, 2),
                'online' => round($online, 2),
                'credito' => round($credito, 2),
                'cambio' => round($cambio, 2),
            ]);

            // Actualizar productos en Kardex y reducir stock
            foreach ($this->items as $item) {
                $producto = Producto::lockForUpdate()->find($item['producto_id']);
                $cantidadTotal = ($item['enteros'] * $item['cantidad_por_medida']) + $item['unidades'];

                // Sincronizar VentaItem.cantidad con la cantidad real deducida del stock,
                // para que una futura cancelación devuelva exactamente lo que se descontó.
                VentaItem::where('id', $item['id'])->update(['cantidad' => $cantidadTotal]);

                if (!comprasHabilitados()) {
                    // SIN control de stock: no tocar stock ni kardex
                } elseif ($producto->control) {
                    // PRODUCTOS CON CONTROL: Reducir stock normalmente
                    // Reducir stock
                    $stockAnterior = $producto->stock;
                    $producto->stock -= $cantidadTotal;
                    $producto->save();

                    // Registrar en Kardex (solo si hay cantidad)
                    if ($cantidadTotal > 0) {
                        Kardex::create([
                            'tenant_id' => currentTenantId(),
                            'user_id' => Auth::id(),
                            'producto_id' => $producto->id,
                            'entrada' => 0,
                            'salida' => $cantidadTotal,
                            'anterior' => $stockAnterior,
                            'saldo' => $producto->stock, // Stock después de la reducción
                            'precio' => round($item['precio'] / ($item['cantidad_por_medida'] ?: 1), 2),
                            'total' => $item['subtotal'],
                            'obs' => 'Venta #' . $this->venta->numero_folio . ($nombreCliente ? ' - ' . $nombreCliente : ''),
                        ]);
                    }
                } else {
                    // PRODUCTOS SIN CONTROL: No modificar stock, pero registrar movimiento
                    if ($cantidadTotal > 0) {
                        Kardex::create([
                            'tenant_id' => currentTenantId(),
                            'user_id' => Auth::id(),
                            'producto_id' => $producto->id,
                            'entrada' => 0,
                            'salida' => $cantidadTotal, // Registrar salida normalmente
                            'anterior' => 0,
                            'saldo' => 0,
                            'precio' => round($item['precio'] / ($item['cantidad_por_medida'] ?: 1), 2),
                            'total' => $item['subtotal'],
                            'obs' => 'Venta #' . $this->venta->numero_folio . ($nombreCliente ? ' - ' . $nombreCliente : ''),
                        ]);
                    }
                }
            }

            // Registrar ingreso por la venta (efectivo + online)
            $ingresoTotal = $efectivo + $online; // El efectivo ya está ajustado si hubo cambio

            if ($ingresoTotal > 0 || $cambio > 0) {
                $detalle = 'Venta #' . $this->venta->numero_folio;

                if ($nombreCliente) {
                    $detalle .= ' - ' . $nombreCliente;
                }

                if ($credito > 0) {
                    $detalle .= ' (Pago parcial: Bs. ' . number_format($efectivoOriginal + $online, 2);
                    if ($efectivoOriginal > 0 && $online > 0) {
                        $detalle .= ' [Ef: ' . number_format($efectivoOriginal, 2) . ' + On: ' . number_format($online, 2) . ']';
                    }
                    $detalle .= ' + Crédito: Bs. ' . number_format($credito, 2) . ')';
                } else {
                    $detalle .= ' (Pago total';
                    if ($efectivoOriginal > 0 && $online > 0) {
                        $detalle .= ': Bs. ' . number_format($efectivoOriginal, 2) . ' efectivo + Bs. ' . number_format($online, 2) . ' online';
                    } elseif ($online > 0) {
                        $detalle .= ': Bs. ' . number_format($online, 2) . ' online';
                    } else {
                        $detalle .= ': Bs. ' . number_format($efectivoOriginal, 2) . ' efectivo';
                    }
                    if ($cambio > 0) {
                        $detalle .= ' - Cambio: Bs. ' . number_format($cambio, 2);
                    }
                    $detalle .= ')';
                }

                Movimiento::create([
                    'tenant_id' => currentTenantId(),
                    'user_id' => Auth::id(),
                    'detalle' => $detalle,
                    'ingreso' => $ingresoTotal,
                    'egreso' => 0,
                ]);
            }

            DB::commit();

            $this->toast('success', 'Venta completada exitosamente');

            // Imprimir ticket automáticamente vía DS Printer (UniversalJob v3) si está configurado
            $config = TenantConfig::getOrCreateForTenant(currentTenantId());
            if ($config->impresion_auto_venta) {
                $ventaCompleta = VentaModel::with([
                    'cliente', 'user',
                    'ventaItems.producto' => fn($q) => $q->withTrashed(),
                ])->find($this->venta->id);
                if ($ventaCompleta) {
                    $built = app(\App\Services\DsPrinterService::class)->buildJobVenta($ventaCompleta, $config);
                    if (!empty($built['ok']) && !empty($built['uri'])) {
                        $this->dispatch('print-agent',
                            uri:        $built['uri'],
                            printer:    $built['printer'] ?? '',
                            paper:      $built['paper'] ?? '80mm',
                            successMsg: 'Venta #' . $ventaCompleta->numero_folio . ' enviada a DS Printer'
                        );
                    }
                }
            }
            if (!empty($config->greenapi_notif_ventas)) {
                try {
                    app(\App\Services\GreenApiService::class)->sendVentaImagen($this->venta, $config);
                } catch (\Throwable) {}
            }
            if (!empty($config->greenapi_notif_credito) && ($this->venta->credito ?? 0) > 0) {
                try {
                    $ventaConCliente = $this->venta->load('cliente');
                    app(\App\Services\GreenApiService::class)->notifyVentaCredito($ventaConCliente, $config);
                } catch (\Throwable) {}
            }
            $this->dispatch('abrir-ticket-y-redirigir');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al finalizar venta: ' . $e->getMessage());
            $this->toast('error', 'Error al finalizar la venta');
            $this->procesandoPago = false;
        }
    }

    public function cancelarPagoEnProceso()
    {
        $this->pasoActual = 0;
        $this->clienteSeleccionado = null;
        $this->mostrarFormNuevoCliente = false;
        $this->montoPagoEfectivo = 0;
        $this->montoPagoOnline = 0;
    }

    #[Computed]
    public function total()
    {
        return collect($this->items)->sum(function ($item) {
            return floatval($item['subtotal'] ?? 0);
        });
    }

    public function render()
    {
        return view('livewire.venta')->layout('layouts.tenant.theme');
    }
}
