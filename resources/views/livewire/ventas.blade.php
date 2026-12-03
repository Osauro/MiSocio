<div>
    {{-- Action Bar estilo FADI --}}
    <div class="ms-action-bar">
        <h1 class="ms-action-title">
            <i class="fa-solid fa-cash-register"></i>
            <span>Ventas</span>
        </h1>

        <div class="ms-action-buttons">
            <button type="button" class="ms-icon-btn btn-primary-ms" wire:click="crearVenta" title="Nueva Venta">
                <i class="fa-solid fa-plus"></i>
                <span class="d-none d-sm-inline">Nueva Venta</span>
            </button>
        </div>
    </div>

    <div class="ms-results-scrollable">
        {{-- Productos coincidentes con la búsqueda (venta rápida con 1 clic) --}}
        @if($productosCoincidentes->isNotEmpty())
            <div class="mb-3 p-2 rounded-3" style="background: var(--ms-surface); border: 1px solid var(--ms-card-border);">
                <div class="text-muted small fw-semibold mb-2">
                    <i class="fa-solid fa-bolt text-primary me-1"></i>
                    Productos que coinciden con "<strong>{{ $search }}</strong>" (clic para iniciar venta):
                </div>
                <div class="d-flex gap-2 overflow-auto pb-1 no-swipe" style="flex-wrap: nowrap;">
                    @foreach($productosCoincidentes as $producto)
                        @php
                            $stockFormateado = $producto->stock_formateado;
                            $sinStock = comprasHabilitados() && $producto->stock <= 0;
                        @endphp
                        <div class="card border shadow-sm flex-shrink-0" style="width: 150px; cursor: pointer;"
                             wire:click="crearVentaConProducto({{ $producto->id }})">
                            <div class="position-relative">
                                <img src="{{ $producto->photo_url }}"
                                     alt="{{ $producto->nombre }}"
                                     class="card-img-top"
                                     style="height: 84px; object-fit: contain; padding: 6px;"
                                     data-fallback="{{ asset('assets/images/product-placeholder.svg') }}">
                                @if(comprasHabilitados())
                                    <span class="position-absolute top-0 end-0 badge {{ $sinStock ? 'bg-danger' : 'bg-dark' }}" style="font-size: 0.64rem; margin: 4px;">
                                        {{ $sinStock ? 'Sin stock' : $stockFormateado }}
                                    </span>
                                @endif
                            </div>
                            <div class="card-body p-2 pt-1 text-center">
                                <p class="mb-1 small fw-bold text-truncate" title="{{ $producto->nombre }}" style="font-size: 0.74rem;">
                                    {{ $producto->nombre }}
                                </p>
                                <div class="d-flex gap-1">
                                    @if(!ventasSoloUnidad() && $producto->precio_por_mayor > 0)
                                        <span class="badge bg-success flex-fill" style="font-size: 0.7rem;">
                                            {{ number_format($producto->precio_por_mayor, 2) }}
                                        </span>
                                    @endif
                                    @if($producto->precio_por_menor > 0)
                                        <span class="badge bg-primary flex-fill" style="font-size: 0.7rem;">
                                            {{ number_format($producto->precio_por_menor, 2) }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="row g-2">
            @forelse($ventas as $venta)
                @php
                    $esCancelada = $venta->estado === 'Eliminado';
                    $esPendiente = $venta->estado === 'Pendiente';
                    $todosItemsVenta = $venta->ventaItems;
                    $maxItems = 8;
                    $totalItems = $todosItemsVenta->count();
                    $restantes = max(0, $totalItems - $maxItems);
                    $total = $venta->efectivo + $venta->online + $venta->credito;
                @endphp
                <div class="col-12 col-md-6 col-xl-4" wire:key="venta-{{ $venta->id }}">
                    <div class="card venta-card-item mb-0 {{ $esCancelada ? 'is-cancelled' : '' }}">
                        <div class="card-header py-2 px-3 d-flex justify-content-between align-items-center gap-2">
                            <div class="d-flex align-items-center gap-2 min-w-0">
                                <span class="fw-bold" style="font-size: 0.94rem;">Venta #{{ $venta->numero_folio }}</span>
                                @if($esCancelada)
                                    <span class="badge bg-danger">Cancelada</span>
                                @elseif($esPendiente)
                                    <span class="badge bg-warning text-dark">Pendiente</span>
                                @endif
                            </div>

                            <div class="d-flex gap-1 flex-shrink-0">
                                @if ($esCancelada)
                                    <button type="button" class="ms-micro-btn" wire:click="verDetalles({{ $venta->id }})" title="Ver detalles">
                                        <i class="fa-solid fa-eye"></i>
                                    </button>
                                @elseif ($venta->estado === 'Completo')
                                    <button type="button" class="ms-micro-btn" wire:click="verDetalles({{ $venta->id }})" title="Ver detalles">
                                        <i class="fa-solid fa-eye"></i>
                                    </button>
                                    <button type="button" class="ms-micro-btn success" wire:click="imprimirTicket({{ $venta->id }})" title="Imprimir ticket">
                                        <i class="fa-solid fa-print"></i>
                                    </button>
                                    @if ($venta->credito > 0)
                                        <button type="button" class="ms-micro-btn warning" wire:click="abrirModalPago({{ $venta->id }})" title="Cobrar crédito">
                                            <i class="fa-solid fa-money-bill"></i>
                                        </button>
                                    @endif
                                @else
                                    @if((int)$venta->user_id === (int)auth()->id() || auth()->user()->canManageCurrentTenant())
                                        <a href="{{ route('venta', ['ventaId' => $venta->id]) }}" class="ms-micro-btn success" title="Continuar venta">
                                            <i class="fa-solid fa-arrow-right"></i>
                                        </a>
                                        <button type="button" class="ms-micro-btn danger"
                                            wire:click="$dispatch('confirm-delete', { id: {{ $venta->id }}, message: '¿Está seguro de eliminar la venta #{{ $venta->numero_folio }}?' })"
                                            title="Cancelar venta">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    @endif
                                @endif
                            </div>
                        </div>

                        <div class="card-body py-2 px-3 d-flex flex-column justify-content-between gap-2">
                            <div class="venta-items-group">
                                @forelse ($todosItemsVenta->take($maxItems) as $item)
                                    <div class="venta-item-wrap" style="cursor: pointer;"
                                         x-on:click="$dispatch('mostrarKardex', { productoId: {{ $item->producto_id }} })"
                                         title="{{ $item->producto->nombre ?? 'Producto' }} ({{ $item->cantidad_formateada }}) — Clic para ver Kardex">
                                        <img class="venta-item-img"
                                             src="{{ $item->producto->photo_url ?? asset('assets/images/product-placeholder.svg') }}"
                                             alt="{{ $item->producto->nombre ?? 'Producto' }}"
                                             data-fallback="{{ asset('assets/images/product-placeholder.svg') }}">
                                        <span class="venta-item-qty">{{ $item->cantidad_formateada }}</span>
                                    </div>
                                @empty
                                    <span class="small text-muted fst-italic">Sin productos agregados</span>
                                @endforelse

                                @if ($restantes > 0)
                                    <button type="button" class="venta-ghost-circle" wire:click="verDetalles({{ $venta->id }})"
                                            title="{{ $restantes }} productos más — Ver detalles">
                                        +{{ $restantes }}
                                    </button>
                                @endif
                            </div>

                            <div class="ms-card-badges">
                                <span class="ms-card-badge ms-badge-total">
                                    <span>Total</span>
                                    <strong>Bs. {{ number_format($total, 2) }}</strong>
                                </span>
                                @if ($venta->efectivo > 0)
                                    <span class="ms-card-badge ms-badge-efectivo" title="Efectivo">
                                        <i class="fa-solid fa-money-bill-wave"></i>
                                        <span>{{ number_format($venta->efectivo, 2) }}</span>
                                    </span>
                                @endif
                                @if ($venta->online > 0)
                                    <span class="ms-card-badge ms-badge-qr" title="QR / Online">
                                        <i class="fa-solid fa-qrcode"></i>
                                        <span>{{ number_format($venta->online, 2) }}</span>
                                    </span>
                                @endif
                                @if ($venta->credito > 0)
                                    <span class="ms-card-badge ms-badge-credito" title="Crédito pendiente">
                                        <i class="fa-solid fa-clock"></i>
                                        <span>{{ number_format($venta->credito, 2) }}</span>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="card-footer py-1 px-3 d-flex justify-content-between align-items-center flex-wrap gap-1" style="font-size: 0.74rem;">
                            <span class="text-truncate" style="max-width: 34%;" title="{{ $venta->user->name ?? 'Usuario' }}">
                                <i class="fa-solid fa-user me-1 opacity-75"></i>{{ $venta->user->name ?? 'Usuario' }}
                            </span>
                            <span>
                                <i class="fa-regular fa-clock me-1 opacity-75"></i>{{ $venta->created_at->format('d/m/Y H:i') }}
                            </span>
                            <span class="text-truncate fw-semibold" style="max-width: 36%;" title="{{ $venta->cliente->nombre ?? 'Sin cliente' }}">
                                <i class="fa-solid fa-user-tie me-1 opacity-75"></i>{{ $venta->cliente->nombre ?? 'Sin cliente' }}
                            </span>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="card text-center py-5">
                        <div class="card-body">
                            <i class="fa-solid fa-shopping-cart fa-3x mb-3 text-muted opacity-50"></i>
                            <p class="h6 text-muted mb-2">No se encontraron ventas</p>
                            <button type="button" class="btn btn-sm btn-primary" wire:click="crearVenta">
                                <i class="fa-solid fa-plus me-1"></i>Crear nueva venta
                            </button>
                        </div>
                    </div>
                </div>
            @endforelse
        </div>

        @include('partials.mobile-load-more', ['results' => $ventas, 'label' => 'ventas'])
    </div>

    @include('partials.paginate-bar', ['results' => $ventas, 'storageKey' => 'ventas'])

    <!-- Modal de Detalles de Venta -->
    @if ($mostrarModal && $ventaSeleccionada)
        <!-- Backdrop del Modal -->
        <div class="modal-backdrop fade show" style="z-index: 1065;"></div>

        <!-- Modal -->
        <div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true"
            style="z-index: 1070; overflow-y: auto;">
            <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                <div class="modal-content shadow-lg border-0">
                    <div class="modal-header text-white" style="background-color: var(--theme-default, #7366ff);">
                        <h5 class="modal-title mb-0">
                            <i class="fa-solid fa-shopping-cart me-2"></i>Venta #{{ $ventaSeleccionada->numero_folio }}
                        </h5>
                        <button type="button" class="btn-close btn-close-white" wire:click="cerrarModal"
                            aria-label="Cerrar"></button>
                    </div>

                    <div class="modal-body p-0">
                        <!-- Tabla de productos -->
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="align-middle">Producto</th>
                                        <th class="text-end align-middle" style="width: 35px;">Cantidad</th>
                                        @if (auth()->user()->canManageCurrentTenant())
                                            <th class="text-end align-middle" style="width: 105px;">Compra</th>
                                        @endif
                                        <th class="text-end align-middle" style="width: 105px;">Precio</th>
                                        <th class="text-end align-middle" style="width: 90px;">P.Unidad</th>
                                        @if (auth()->user()->canManageCurrentTenant())
                                            <th class="text-end align-middle" style="width: 105px;">Beneficio</th>
                                        @endif
                                        <th class="text-end align-middle" style="width: 130px;">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($ventaSeleccionada->ventaItems as $item)
                                        @php
                                            $nombreCompleto = $item->producto->nombre ?? 'Producto';
                                            $nombreMostrar  = mb_strlen($nombreCompleto) > 22
                                                ? mb_substr($nombreCompleto, 0, 11) . '…' . mb_substr($nombreCompleto, -9)
                                                : $nombreCompleto;
                                        @endphp
                                        <tr style="cursor: pointer;"
                                            x-on:click="$dispatch('mostrarKardex', { productoId: {{ $item->producto_id }} })"
                                            title="{{ $nombreCompleto }}">
                                            <td class="align-middle" style="max-width: 220px;">
                                                <strong class="d-block text-truncate">{{ $nombreMostrar }}</strong>
                                            </td>
                                            <td class="text-end align-middle" style="width: 35px;">{{ $item->cantidad_formateada }}</td>
                                            @if (auth()->user()->canManageCurrentTenant())
                                                <td class="text-end align-middle text-truncate" style="max-width: 105px;">{{ number_format($item->precio_compra_por_paquete, 2) }}</td>
                                            @endif
                                            <td class="text-end align-middle text-truncate" style="max-width: 105px;">{{ number_format($item->precio_por_paquete, 2) }}</td>
                                            <td class="text-end align-middle text-truncate" style="max-width: 90px;">{{ number_format($item->precio_unitario, 2) }}</td>
                                            @if (auth()->user()->canManageCurrentTenant())
                                                <td class="text-end align-middle text-truncate" style="max-width: 105px;">{{ number_format($item->beneficio_por_paquete, 2) }}</td>
                                            @endif
                                            <td class="text-end align-middle text-truncate" style="max-width: 130px;"><strong>{{ number_format($item->subtotal, 2) }}</strong></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Tarjetas de totales -->
                        @php
                            $totalVenta = $ventaSeleccionada->efectivo + $ventaSeleccionada->online + $ventaSeleccionada->credito;
                            $beneficioTotal = $ventaSeleccionada->ventaItems->sum('beneficio');
                            $isAdmin = auth()->user()->canManageCurrentTenant();

                            // Crear array de tarjetas
                            $tarjetas = [];
                            $tarjetas[] = ['label' => 'Total', 'valor' => $totalVenta, 'color' => ''];
                            if ($isAdmin) {
                                $tarjetas[] = ['label' => 'Beneficio', 'valor' => $beneficioTotal, 'color' => $beneficioTotal >= 0 ? 'text-success' : 'text-danger'];
                            }
                            if ($ventaSeleccionada->efectivo > 0) {
                                $tarjetas[] = ['label' => 'Efectivo', 'valor' => $ventaSeleccionada->efectivo, 'color' => ''];
                            }
                            if ($ventaSeleccionada->online > 0) {
                                $tarjetas[] = ['label' => 'Online', 'valor' => $ventaSeleccionada->online, 'color' => ''];
                            }
                            if ($ventaSeleccionada->credito > 0) {
                                $tarjetas[] = ['label' => 'Crédito', 'valor' => $ventaSeleccionada->credito, 'color' => ''];
                            }

                            $numTarjetas = count($tarjetas);

                            // Distribuir en filas (máximo 4 por fila)
                            // 5: 2+3, 6: 3+3, 7: 3+4
                            if ($numTarjetas <= 4) {
                                $filas = [array_slice($tarjetas, 0, $numTarjetas)];
                            } elseif ($numTarjetas == 5) {
                                $filas = [array_slice($tarjetas, 0, 2), array_slice($tarjetas, 2, 3)];
                            } elseif ($numTarjetas == 6) {
                                $filas = [array_slice($tarjetas, 0, 3), array_slice($tarjetas, 3, 3)];
                            } else {
                                $filas = [array_slice($tarjetas, 0, 3), array_slice($tarjetas, 3, 4)];
                            }
                        @endphp
                        <div class="p-3">
                            @foreach ($filas as $fila)
                                @php
                                    $numEnFila = count($fila);
                                    // Clase de columna según cantidad en la fila (móvil col-6, desktop dinámico)
                                    $colClass = match($numEnFila) {
                                        1 => 'col-6 col-md-12',
                                        2 => 'col-6',
                                        3 => 'col-6 col-md-4',
                                        4 => 'col-6 col-md-3',
                                        default => 'col-6 col-md-3'
                                    };
                                @endphp
                                <div class="row g-2 @if (!$loop->last) mb-2 @endif">
                                    @foreach ($fila as $tarjeta)
                                        <div class="{{ $colClass }}">
                                            <div class="rounded px-3 py-2 text-center h-100 d-flex flex-column justify-content-center align-items-center" style="background-color: #f0f0f0;">
                                                <small class="text-dark d-block">{{ $tarjeta['label'] }}</small>
                                                <span class="fw-bold fs-5 {{ $tarjeta['color'] ?: 'text-dark' }}">Bs. {{ number_format($tarjeta['valor'], 2) }}</span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="modal-footer bg-light py-2">
                        <div class="d-flex justify-content-between align-items-center w-100 gap-2">
                            <div class="row g-2 flex-grow-1">
                                <div class="col-4">
                                    <div class="rounded px-2 py-1 text-center" style="background-color: #f0f0f0;">
                                        <small class="text-muted d-block" style="font-size: 0.7rem;"><i class="fa-solid fa-user me-1"></i>Vendedor</small>
                                        <span class="fw-bold text-dark" style="font-size: 0.8rem;">{{ $ventaSeleccionada->user->name ?? 'Usuario' }}</span>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="rounded px-2 py-1 text-center" style="background-color: #f0f0f0;">
                                        <small class="text-muted d-block" style="font-size: 0.7rem;"><i class="fa-solid fa-calendar me-1"></i>Fecha</small>
                                        <span class="fw-bold text-dark" style="font-size: 0.8rem;">{{ $ventaSeleccionada->created_at->format('d/m/Y H:i') }}</span>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="rounded px-2 py-1 text-center" style="background-color: #f0f0f0;">
                                        <small class="text-muted d-block" style="font-size: 0.7rem;"><i class="fa-solid fa-user-tie me-1"></i>Cliente</small>
                                        <span class="fw-bold text-dark" style="font-size: 0.8rem;">{{ $ventaSeleccionada->cliente->nombre ?? 'Sin cliente' }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex gap-1 flex-shrink-0">
                                @if ($ventaSeleccionada->estado !== 'Eliminado')
                                    <button class="btn btn-sm btn-danger" wire:click="$dispatch('confirm-delete', { id: {{ $ventaSeleccionada->id }}, message: '¿Está seguro de eliminar la venta #{{ $ventaSeleccionada->numero_folio }}?' })" title="Eliminar">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                @endif
                                <button class="btn btn-sm btn-secondary" wire:click="generarPDF({{ $ventaSeleccionada->id }})" title="Generar PDF">
                                    <i class="fa-solid fa-file-pdf"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal de Resumen de Eliminación -->
    @if ($mostrarResumenEliminacion && !empty($resumenEliminacion))
        <!-- Backdrop del Modal -->
        <div class="modal-backdrop fade show" style="z-index: 1065;"></div>

        <!-- Modal -->
        <div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true"
            style="z-index: 1070; overflow-y: auto;">
            <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                <div class="modal-content shadow-lg border-0">
                    <div class="modal-header text-white" style="background-color: var(--theme-default, #7366ff);">
                        <h5 class="modal-title mb-0">
                            <i class="fa-solid fa-check-circle me-2"></i>
                            Venta Eliminada #{{ $resumenEliminacion['venta_id'] }}
                        </h5>
                        <button type="button" class="btn-close btn-close-white" wire:click="cerrarResumen"
                            aria-label="Cerrar"></button>
                    </div>

                    <div class="modal-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="align-middle">Producto</th>
                                        <th class="text-end align-middle">Anterior</th>
                                        <th class="text-end align-middle">Cantidad</th>
                                        <th class="text-end align-middle">Nuevo</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($resumenEliminacion['productos'] as $producto)
                                        <tr>
                                            <td class="align-middle text-truncate">
                                                <strong>{{ $producto['nombre'] }}</strong>
                                            </td>
                                            <td class="text-end align-middle text-truncate">
                                                <span class="badge bg-warning text-dark">
                                                    {{ $producto['stock_anterior_formateado'] }}
                                                </span>
                                            </td>
                                            <td class="text-end align-middle text-truncate">
                                                <span class="badge bg-info text-dark">
                                                    {{ $producto['cantidad_formateada'] }}
                                                </span>
                                            </td>
                                            <td class="text-end align-middle text-truncate">
                                                <span class="badge bg-success">
                                                    {{ $producto['stock_nuevo_formateado'] }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="modal-footer bg-light">
                        <div class="row g-2 justify-content-center w-100">
                            <div class="col-6 col-md-4">
                                <div class="rounded px-3 py-2 text-center h-100 d-flex flex-column justify-content-center" style="background-color: #f0f0f0;">
                                    <small class="text-dark d-block">Retirado de Caja</small>
                                    <span class="fw-bold fs-5 text-danger">Bs. {{ number_format($resumenEliminacion['devuelto_caja'] ?? 0, 2) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @script
        <script>
            // Gestionar el estado del body cuando hay modales abiertos
            $wire.on('$refresh', () => {
                if ($wire.mostrarErrorStock || $wire.mostrarResumenEliminacion || $wire.mostrarModal) {
                    document.body.classList.add('modal-open');
                    document.body.style.overflow = 'hidden';
                    document.body.style.paddingRight = '0px';
                } else {
                    document.body.classList.remove('modal-open');
                    document.body.style.overflow = '';
                    document.body.style.paddingRight = '';
                }
            });

            // Cerrar modal al hacer clic fuera del contenido
            document.addEventListener('click', function(e) {
                // Detectar clic en el backdrop
                if (e.target.classList.contains('modal-backdrop')) {
                    if ($wire.mostrarErrorStock) {
                        $wire.call('cerrarErrorStock');
                    } else if ($wire.mostrarResumenEliminacion) {
                        $wire.call('cerrarResumen');
                    } else if ($wire.mostrarModal) {
                        $wire.call('cerrarModal');
                    }
                }

                // Detectar clic en el área del modal pero fuera del modal-content
                if (e.target.classList.contains('modal') && e.target.classList.contains('show')) {
                    if ($wire.mostrarErrorStock) {
                        $wire.call('cerrarErrorStock');
                    } else if ($wire.mostrarResumenEliminacion) {
                        $wire.call('cerrarResumen');
                    } else if ($wire.mostrarModal) {
                        $wire.call('cerrarModal');
                    }
                }
            });

            $wire.on('alert', (event) => {
                // En Livewire 3, el evento llega como array
                const data = event[0] || event;
                Swal.fire({
                    title: data.type === 'success' ? '¡Éxito!' : 'Error',
                    text: data.message,
                    icon: data.type,
                    confirmButtonColor: data.type === 'success' ? '#28a745' : '#d33',
                    confirmButtonText: 'Aceptar'
                });
            });

            $wire.on('confirm-delete', (event) => {
                const data = event[0] || event;
                Swal.fire({
                    title: '¿Está seguro?',
                    text: data.message,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $wire.call('eliminar', data.id);
                    }
                });
            });

            // El botón imprimir llama wire:click="imprimirTicket(id)"
            // que construye el job ESC/POS en PHP y despacha 'enviar-a-agente'
            // El listener global en theme.blade.php se encarga del POST al agente.

            // Manejo de teclado para el modal de pago
            document.addEventListener('keydown', function(e) {
                if (!$wire.mostrarModalPago || $wire.procesandoPago) return;

                if (e.key === 'Enter') {
                    e.preventDefault();
                    const efectivo = parseFloat($wire.montoPagoEfectivo || 0);
                    const online = parseFloat($wire.montoPagoOnline || 0);
                    const totalPago = efectivo + online;
                    const creditoPendiente = parseFloat($wire.ventaAPagar.credito);
                    if (totalPago > 0 && totalPago <= creditoPendiente) {
                        $wire.pagarCredito();
                    }
                }

                if (e.key === 'Escape') {
                    e.preventDefault();
                    $wire.cerrarModalPago();
                }
            });

            // Focus inicial al abrir modal de pago
            Livewire.hook('morph.updated', ({ el, component }) => {
                if ($wire.mostrarModalPago && !$wire.procesandoPago) {
                    setTimeout(() => {
                        const input = document.querySelector('#montoPagoEfectivo');
                        if (input) { input.focus(); input.select(); }
                    }, 100);
                }
            });
        </script>
    @endscript

    <!-- Modal de Filtro de Fechas -->
    @if ($mostrarModalFiltro)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Filtrar por Fechas</h5>
                        <button type="button" class="btn-close" wire:click="cerrarModalFiltro"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Desde</label>
                                <input type="date" class="form-control" wire:model.live="fecha_inicio"
                                    @if($fecha_fin) max="{{ $fecha_fin }}" @endif>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Hasta</label>
                                <input type="date" class="form-control" wire:model.live="fecha_fin"
                                    @if($fecha_inicio) min="{{ $fecha_inicio }}" @endif
                                    @if(!$fecha_inicio) disabled @endif>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-primary" wire:click="cerrarModalFiltro">Cerrar</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Overlay de Pago de Crédito - Paso 1: Añadir Fondos -->
    {{-- Modal de Pago de Crédito --}}
    @if ($mostrarModalPago && $ventaAPagar)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.58); backdrop-filter: blur(4px); overflow-y: auto;"
            x-data="{
                efectivo: {{ $montoPagoEfectivo ?? 0 }},
                online: {{ $montoPagoOnline ?? 0 }},
                creditoTotal: {{ $ventaAPagar->credito }},
                get totalPago() {
                    return parseFloat(this.efectivo || 0) + parseFloat(this.online || 0);
                },
                get creditoRestante() {
                    return Math.max(0, this.creditoTotal - this.totalPago);
                },
                finalizarPago() {
                    if ({{ $procesandoPago ? 'true' : 'false' }} || this.totalPago <= 0 || this.totalPago > this.creditoTotal) {
                        return;
                    }
                    $wire.set('montoPagoEfectivo', this.efectivo);
                    $wire.set('montoPagoOnline', this.online);
                    $wire.pagarCredito();
                }
            }"
            @keydown.enter="finalizarPago()">
            <div class="modal-dialog modal-dialog-centered" style="max-width: 600px;">
                <div class="modal-content shadow-lg">
                    <div class="modal-header bg-success text-white">
                        <h5 class="modal-title">
                            <i class="fa-solid fa-money-bill me-2"></i>
                            Pagar Crédito
                        </h5>
                        <button type="button" class="btn-close btn-close-white" wire:click="cerrarModalPago" {{ $procesandoPago ? 'disabled' : '' }}></button>
                    </div>
                    <div class="modal-body">
                        <!-- Información de la Venta -->
                        <div class="row g-2 mb-4">
                            <div class="col-6">
                                <div class="p-2 bg-light rounded text-center">
                                    <small class="text-muted d-block">Venta:</small>
                                    <strong class="d-block text-dark">#{{ $ventaAPagar->numero_folio }}</strong>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-2 bg-light rounded text-center">
                                    <small class="text-muted d-block">Cliente:</small>
                                    <strong class="d-block text-truncate text-dark px-2" title="{{ $ventaAPagar->cliente->nombre ?? 'Sin cliente' }}">{{ $ventaAPagar->cliente->nombre ?? 'Sin cliente' }}</strong>
                                </div>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <!-- Total Crédito -->
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Total Crédito</label>
                                <div class="input-group input-group-lg">
                                    <span class="input-group-text">Bs.</span>
                                    <input type="number"
                                        class="form-control bg-danger bg-opacity-10 text-danger fw-bold text-end"
                                        :value="creditoTotal"
                                        disabled>
                                </div>
                            </div>

                            <!-- Efectivo -->
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Efectivo</label>
                                <div class="input-group input-group-lg">
                                    <span class="input-group-text">Bs.</span>
                                    <input type="number"
                                        id="montoPagoEfectivo"
                                        class="form-control text-end"
                                        x-model.number="efectivo"
                                        step="0.01"
                                        min="0"
                                        :max="creditoTotal"
                                        placeholder="0.00"
                                        {{ $procesandoPago ? 'disabled' : '' }}>
                                </div>
                            </div>

                            <!-- Online -->
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Online</label>
                                <div class="input-group input-group-lg">
                                    <span class="input-group-text">Bs.</span>
                                    <input type="number"
                                        id="montoPagoOnline"
                                        class="form-control text-end"
                                        x-model.number="online"
                                        step="0.01"
                                        min="0"
                                        :max="creditoTotal"
                                        placeholder="0.00"
                                        {{ $procesandoPago ? 'disabled' : '' }}>
                                </div>
                            </div>

                            <!-- Crédito Restante -->
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Crédito Restante</label>
                                <div class="input-group input-group-lg">
                                    <span class="input-group-text">Bs.</span>
                                    <input type="number"
                                        class="form-control fw-bold text-end"
                                        :class="creditoRestante > 0 ? 'bg-warning bg-opacity-10 text-warning' : 'bg-success bg-opacity-10 text-success'"
                                        :value="creditoRestante.toFixed(2)"
                                        disabled>
                                </div>
                            </div>
                        </div>

                        <!-- Resumen en barra horizontal -->
                        <div class="row g-2 mb-3">
                            <div class="col-4">
                                <div class="p-2 bg-light rounded text-center">
                                    <small class="text-muted d-block">Total a Pagar:</small>
                                    <strong class="d-block" :class="totalPago > 0 ? 'text-success' : 'text-muted'">
                                        Bs. <span x-text="totalPago.toFixed(2)">0.00</span>
                                    </strong>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="p-2 bg-light rounded text-center">
                                    <small class="text-muted d-block">Efectivo:</small>
                                    <strong class="d-block text-primary">Bs. <span x-text="(efectivo || 0).toFixed(2)">0.00</span></strong>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="p-2 bg-light rounded text-center">
                                    <small class="text-muted d-block">Online:</small>
                                    <strong class="d-block text-info">Bs. <span x-text="(online || 0).toFixed(2)">0.00</span></strong>
                                </div>
                            </div>
                        </div>

                        <div x-show="totalPago > creditoTotal" class="alert alert-danger mb-0">
                            <i class="fa-solid fa-exclamation-triangle me-1"></i>
                            El monto total excede la deuda pendiente
                        </div>
                    </div>
                    <div class="modal-footer gap-2 justify-content-end">
                        {{-- Cancelar: solo icono --}}
                        <button type="button"
                            class="btn btn-secondary"
                            wire:click="cerrarModalPago"
                            title="Cancelar"
                            {{ $procesandoPago ? 'disabled' : '' }}>
                            <i class="fa-solid fa-times"></i>
                        </button>

                        {{-- WhatsApp: solo icono, envía ticket recordatorio al cliente --}}
                        @if ($ventaAPagar && $ventaAPagar->cliente && $ventaAPagar->cliente->celular)
                            <button type="button"
                                class="btn btn-success"
                                wire:click="enviarRecordatorioWhatsApp"
                                wire:loading.attr="disabled"
                                wire:target="enviarRecordatorioWhatsApp"
                                title="Enviar recordatorio de deuda a {{ $ventaAPagar->cliente->nombre }}"
                                {{ $procesandoPago ? 'disabled' : '' }}>
                                <i class="fa-brands fa-whatsapp" wire:loading.remove wire:target="enviarRecordatorioWhatsApp"></i>
                                <span class="spinner-border spinner-border-sm" wire:loading wire:target="enviarRecordatorioWhatsApp"></span>
                            </button>
                        @else
                            <button type="button" class="btn btn-success" disabled title="Cliente sin número registrado">
                                <i class="fa-brands fa-whatsapp"></i>
                            </button>
                        @endif

                        {{-- Completar --}}
                        <button type="button"
                            class="btn btn-primary"
                            @click="finalizarPago()"
                            :disabled="{{ $procesandoPago ? 'true' : 'false' }} || totalPago <= 0 || totalPago > creditoTotal">
                            @if ($procesandoPago)
                                <span class="spinner-border spinner-border-sm me-1"></span>
                                Procesando...
                            @else
                                <i class="fa-solid fa-check me-1"></i>
                                Completar
                            @endif
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal de Procesando (Spinner Completo) --}}
    @if ($procesandoPago && $mostrarModalPago)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.7); z-index: 1060;">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content bg-transparent border-0 shadow-lg">
                    <div class="modal-body text-center py-5">
                        <div class="spinner-border text-primary mb-3" role="status" style="width: 4rem; height: 4rem;">
                            <span class="visually-hidden">Procesando...</span>
                        </div>
                        <h5 class="text-white mb-2">
                            <i class="fa-solid fa-clock me-2"></i>
                            Procesando pago
                        </h5>
                        <p class="text-white-50 mb-0">Por favor espere mientras se completa la transacción</p>
                        <div class="progress mt-3" style="height: 3px;">
                            <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" role="progressbar" style="width: 100%"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Componente anidado de Kardex Modal -->
    <livewire:kardex-modal wire:key="ventas-kardex-modal" />
</div>
