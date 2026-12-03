<div>
    {{-- Action Bar estilo FADI (sin filtro de fechas por defecto, orden por prioridad) --}}
    <div class="ms-action-bar">
        <h1 class="ms-action-title">
            <i class="fa-solid fa-handshake"></i>
            <span>Préstamos</span>
        </h1>

        <div class="ms-action-buttons">
            <button type="button" class="ms-icon-btn btn-primary-ms" wire:click="crearPrestamo" title="Nuevo Préstamo">
                <i class="fa-solid fa-plus"></i>
                <span class="d-none d-sm-inline">Nuevo Préstamo</span>
            </button>
        </div>
    </div>

    <div class="ms-results-scrollable">
        <div class="row g-2">
            @forelse($prestamos as $prestamo)
                @php
                    $estadoReal = $prestamo->estado_real;
                    $todosItemsPrestamo = $prestamo->prestamoItems;
                    $maxItems = 8;
                    $totalItems = $todosItemsPrestamo->count();
                    $restantes = max(0, $totalItems - $maxItems);
                    $badgeClass = match($estadoReal) {
                        'Pendiente' => 'bg-warning text-dark',
                        'Prestado'  => 'bg-info text-dark',
                        'Vencido'   => 'bg-danger',
                        'Devuelto'  => 'bg-success',
                        default     => 'bg-secondary',
                    };
                @endphp
                <div class="col-12 col-md-6 col-xl-4" wire:key="prestamo-{{ $prestamo->id }}">
                    <div class="card prestamo-card-item mb-0 {{ $estadoReal === 'Devuelto' ? 'is-cancelled' : '' }}"
                         style="{{ $estadoReal === 'Vencido' ? 'border-color: var(--ms-danger) !important;' : ($estadoReal === 'Pendiente' ? 'border-color: var(--ms-warning) !important;' : '') }}">
                        <div class="card-header py-2 px-3 d-flex justify-content-between align-items-center gap-2">
                            <div class="d-flex align-items-center gap-2 min-w-0">
                                <span class="fw-bold" style="font-size: 0.94rem;">Préstamo #{{ $prestamo->numero_folio }}</span>
                                <span class="badge {{ $badgeClass }}">{{ $estadoReal }}</span>
                            </div>

                            <div class="d-flex gap-1 flex-shrink-0">
                                @if ($estadoReal === 'Pendiente')
                                    <a href="{{ route('prestamo', ['prestamoId' => $prestamo->id]) }}" class="ms-micro-btn warning" title="Continuar préstamo">
                                        <i class="fa-solid fa-arrow-right"></i>
                                    </a>
                                @else
                                    <button type="button" class="ms-micro-btn" wire:click="verDetalles({{ $prestamo->id }})" title="Ver detalles / Devolución">
                                        <i class="fa-solid fa-eye"></i>
                                    </button>
                                    @if (!in_array($estadoReal, ['Vencido', 'Devuelto']))
                                        <button type="button" class="ms-micro-btn success" wire:click="imprimirTicket({{ $prestamo->id }})" title="Imprimir ticket">
                                            <i class="fa-solid fa-print"></i>
                                        </button>
                                    @endif
                                @endif
                            </div>
                        </div>

                        <div class="card-body py-2 px-3 d-flex flex-column justify-content-between gap-2">
                            <div class="venta-items-group">
                                @forelse ($todosItemsPrestamo->take($maxItems) as $item)
                                    <div class="venta-item-wrap" style="cursor: pointer;"
                                         x-on:click="$dispatch('mostrarKardex', { productoId: {{ $item->producto_id }} })"
                                         title="{{ $item->producto->nombre ?? 'Producto' }} ({{ $item->cantidad }}) — Clic para ver Kardex">
                                        <img class="venta-item-img"
                                             src="{{ $item->producto->photo_url ?? asset('assets/images/product-placeholder.svg') }}"
                                             alt="{{ $item->producto->nombre ?? 'Producto' }}"
                                             data-fallback="{{ asset('assets/images/product-placeholder.svg') }}">
                                        <span class="venta-item-qty">{{ $item->cantidad }}</span>
                                    </div>
                                @empty
                                    <span class="small text-muted fst-italic">Sin ítems registrados</span>
                                @endforelse

                                @if ($restantes > 0)
                                    <button type="button" class="venta-ghost-circle" wire:click="verDetalles({{ $prestamo->id }})"
                                            title="{{ $restantes }} productos más">
                                        +{{ $restantes }}
                                    </button>
                                @endif
                            </div>

                            <div class="ms-card-badges">
                                <span class="ms-card-badge ms-badge-total">
                                    <i class="fa-solid fa-coins"></i>
                                    <strong>Bs. {{ number_format($prestamo->total, 2) }}</strong>
                                </span>
                                @if ($prestamo->expired_at && $estadoReal !== 'Devuelto')
                                    <span class="ms-card-badge {{ $estadoReal === 'Vencido' ? 'ms-badge-vence' : 'ms-badge-credito' }}">
                                        <i class="fa-solid fa-calendar-check"></i>
                                        <span>Vence: {{ $prestamo->expired_at->format('d/m/Y') }}</span>
                                    </span>
                                @endif
                                @if ($estadoReal === 'Devuelto')
                                    <span class="ms-card-badge ms-badge-efectivo">
                                        <i class="fa-solid fa-rotate-left"></i>
                                        <span>Dev: {{ $prestamo->updated_at->format('d/m/Y') }}</span>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="card-footer py-1 px-3 d-flex justify-content-between align-items-center flex-wrap gap-1" style="font-size: 0.74rem;">
                            <span class="text-truncate" style="max-width: 34%;">
                                <i class="fa-solid fa-user-tie me-1 opacity-75"></i>{{ $prestamo->user->name ?? 'Usuario' }}
                            </span>
                            <span>
                                <i class="fa-regular fa-clock me-1 opacity-75"></i>{{ $prestamo->created_at->format('d/m/Y H:i') }}
                            </span>
                            <span class="text-truncate fw-semibold" style="max-width: 36%;">
                                <i class="fa-solid fa-user me-1 opacity-75"></i>{{ $prestamo->cliente->nombre ?? 'Sin cliente' }}
                            </span>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="card text-center py-5">
                        <div class="card-body">
                            <i class="fa-solid fa-handshake fa-3x mb-3 text-muted opacity-50"></i>
                            <p class="h6 text-muted mb-2">No se encontraron préstamos</p>
                            <button type="button" class="btn btn-sm btn-primary" wire:click="crearPrestamo">
                                <i class="fa-solid fa-plus me-1"></i>Crear nuevo préstamo
                            </button>
                        </div>
                    </div>
                </div>
            @endforelse
        </div>

        @include('partials.mobile-load-more', ['results' => $prestamos, 'label' => 'préstamos'])
    </div>

    @include('partials.paginate-bar', ['results' => $prestamos, 'storageKey' => 'prestamos'])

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
                                    @if ($fecha_fin) max="{{ $fecha_fin }}" @endif>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Hasta</label>
                                <input type="date" class="form-control" wire:model.live="fecha_fin"
                                    @if ($fecha_inicio) min="{{ $fecha_inicio }}" @endif
                                    @if (!$fecha_inicio) disabled @endif>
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

    <!-- Modal de Detalles de Préstamo -->
    @if ($mostrarModal && $prestamoSeleccionado)
        <!-- Backdrop del Modal -->
        <div class="modal-backdrop fade show" style="z-index: 1065;"></div>

        <!-- Modal -->
        <div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true"
            style="z-index: 1070; overflow-y: auto;">
            <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                <div class="modal-content shadow-lg border-0">
                    <div class="modal-header text-white" style="background-color: var(--theme-default, #7366ff);">
                        <h5 class="modal-title mb-0">
                            <i class="fa-solid fa-handshake me-2"></i>Préstamo
                            #{{ $prestamoSeleccionado->numero_folio }}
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
                                        <th class="text-center align-middle">Cantidad</th>
                                        <th class="text-end align-middle">Precio</th>
                                        <th class="text-end align-middle">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($prestamoSeleccionado->prestamoItems as $item)
                                        <tr style="cursor: pointer;"
                                            x-on:click="$dispatch('mostrarKardex', { productoId: {{ $item->producto_id }} })"
                                            title="Clic para ver movimientos de Kardex">
                                            <td class="align-middle text-truncate">
                                                <strong>{{ $item->producto->nombre ?? 'Producto' }}</strong>
                                            </td>
                                            <td class="text-center align-middle text-truncate">
                                                <span class="badge bg-info text-dark">{{ $item->cantidad }}</span>
                                            </td>
                                            <td class="text-end align-middle text-truncate">Bs.
                                                {{ number_format($item->precio_por_paquete, 2) }}</td>
                                            <td class="text-end align-middle text-truncate">
                                                <strong>Bs. {{ number_format($item->subtotal, 2) }}</strong>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Tarjeta de depósito y fechas -->
                        <div class="p-3">
                            <div class="row g-2 justify-content-center">
                                <div class="col-6 col-md-3">
                                    <div class="rounded text-center h-100 d-flex flex-column justify-content-center py-2 px-2" style="background-color: #f0f0f0; min-height: 72px;">
                                        <span class="text-muted" style="font-size: 0.7rem; text-transform: uppercase; letter-spacing: .05em;">Total</span>
                                        <span class="fw-bold text-dark" style="font-size: 1rem;">Bs. {{ number_format($prestamoSeleccionado->total, 2) }}</span>
                                        <span class="text-muted" style="font-size: 0.7rem;">En garantía</span>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="rounded text-center h-100 d-flex flex-column justify-content-center py-2 px-2" style="background-color: #f0f0f0; min-height: 72px;">
                                        <span class="text-muted" style="font-size: 0.7rem; text-transform: uppercase; letter-spacing: .05em;">Fecha préstamo</span>
                                        <span class="fw-bold text-dark" style="font-size: 1rem;">{{ $prestamoSeleccionado->created_at->format('d/m/Y') }}</span>
                                        <span class="text-muted" style="font-size: 0.7rem;">{{ $prestamoSeleccionado->created_at->format('H:i') }}</span>
                                    </div>
                                </div>
                                @if ($prestamoSeleccionado->expired_at && $prestamoSeleccionado->estado !== 'Devuelto')
                                    <div class="col-6 col-md-3">
                                        <div class="rounded text-center h-100 d-flex flex-column justify-content-center py-2 px-2" style="background-color: #fff3cd; min-height: 72px;">
                                            <span class="text-muted" style="font-size: 0.7rem; text-transform: uppercase; letter-spacing: .05em;">Vencimiento</span>
                                            <span class="fw-bold text-dark" style="font-size: 1rem;">{{ $prestamoSeleccionado->expired_at->format('d/m/Y') }}</span>
                                            <span class="text-muted" style="font-size: 0.7rem;">— —</span>
                                        </div>
                                    </div>
                                @endif
                                @if ($prestamoSeleccionado->estado === 'Devuelto')
                                    <div class="col-6 col-md-3">
                                        <div class="rounded text-center h-100 d-flex flex-column justify-content-center py-2 px-2" style="background-color: #d1e7dd; min-height: 72px;">
                                            <span class="text-muted" style="font-size: 0.7rem; text-transform: uppercase; letter-spacing: .05em;">Devolución</span>
                                            <span class="fw-bold text-dark" style="font-size: 1rem;">{{ $prestamoSeleccionado->updated_at->format('d/m/Y') }}</span>
                                            <span class="text-muted" style="font-size: 0.7rem;">{{ $prestamoSeleccionado->updated_at->format('H:i') }}</span>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer bg-light py-2">
                        <div class="d-flex justify-content-between align-items-center w-100 gap-2">
                            <div class="row g-2 flex-grow-1">
                                <div class="col-6">
                                    <div class="rounded px-2 py-1 text-center" style="background-color: #f0f0f0;">
                                        <small class="text-muted d-block" style="font-size: 0.7rem;"><i class="fa-solid fa-user-tie me-1"></i>Vendedor</small>
                                        <span class="fw-bold text-dark" style="font-size: 0.8rem;">{{ $prestamoSeleccionado->user->name ?? 'Usuario' }}</span>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="rounded px-2 py-1 text-center" style="background-color: #f0f0f0;">
                                        <small class="text-muted d-block" style="font-size: 0.7rem;"><i class="fa-solid fa-user me-1"></i>Cliente</small>
                                        <span class="fw-bold text-dark" style="font-size: 0.8rem;">{{ $prestamoSeleccionado->cliente->nombre ?? 'Sin cliente' }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="flex-shrink-0">
                                @if ($prestamoSeleccionado->estado === 'Prestado')
                                    <button type="button" class="btn btn-success btn-sm" wire:click="procesarDevolucion"
                                        wire:loading.attr="disabled" @if ($procesandoDevolucion) disabled @endif>
                                        <span wire:loading.remove wire:target="procesarDevolucion">
                                            <i class="fa-solid fa-rotate-left me-1"></i>Devolver
                                        </span>
                                        <span wire:loading wire:target="procesarDevolucion">
                                            <i class="fa-solid fa-spinner fa-spin me-1"></i>Procesando...
                                        </span>
                                    </button>
                                @else
                                    <span class="badge bg-{{ $prestamoSeleccionado->estado === 'Devuelto' ? 'success' : ($prestamoSeleccionado->estado_real === 'Vencido' ? 'danger' : 'secondary') }} fs-6">
                                        {{ $prestamoSeleccionado->estado_real }}
                                    </span>
                                @endif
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
                if ($wire.mostrarModal || $wire.mostrarModalFiltro) {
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
                if (e.target.classList.contains('modal-backdrop') ||
                    (e.target.classList.contains('modal') && e.target.classList.contains('show'))) {
                    if ($wire.mostrarModal) {
                        $wire.call('cerrarModal');
                    } else if ($wire.mostrarModalFiltro) {
                        $wire.call('cerrarModalFiltro');
                    }
                }
            });

            // SweetAlert para toasts
            $wire.on('alert', (event) => {
                const data = event[0] || event;
                Swal.fire({
                    title: data.type === 'success' ? '¡Éxito!' : 'Error',
                    text: data.message,
                    icon: data.type,
                    confirmButtonColor: data.type === 'success' ? '#28a745' : '#d33',
                    confirmButtonText: 'Aceptar'
                });
            });

            /*
             * El botón imprimir llama wire:click="imprimirTicket(id)"
             * que construye el job ESC/POS en PHP y despacha 'enviar-a-agente'.
             * El listener global en theme.blade.php se encarga del POST al agente.
             */
        </script>
    @endscript

    <!-- Componente anidado de Kardex Modal -->
    <livewire:kardex-modal wire:key="prestamos-kardex-modal" />
</div>
