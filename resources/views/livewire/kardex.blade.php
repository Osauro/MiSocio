<div x-data="{ viewMode: localStorage.getItem('ms_view_kardex') || 'table', setView(m) { this.viewMode = m; localStorage.setItem('ms_view_kardex', m); } }">
    <div class="ms-action-bar">
        <h1 class="ms-action-title">
            <i class="fa-solid fa-clipboard-list"></i>
            <span>Kardex</span>
        </h1>
        <div class="ms-action-buttons">
            <div class="ms-view-switch" title="Cambiar vista">
                <button type="button" :class="{ 'active': viewMode === 'cards' }" @click="setView('cards')" title="Tarjetas">
                    <i class="fa-solid fa-grip"></i>
                </button>
                <button type="button" :class="{ 'active': viewMode === 'table' }" @click="setView('table')" title="Tabla">
                    <i class="fa-solid fa-table-list"></i>
                </button>
            </div>
        </div>
    </div>

    <div class="ms-results-scrollable">
        @if($kardex->count() > 0)
            {{-- Vista Tarjetas --}}
            <div class="ms-card-grid" x-show="viewMode === 'cards'" x-cloak>
                @foreach($kardex as $item)
                    @php
                        $cantidadPorMedida = $item->producto->cantidad ?? 1;
                        $esEntrada = $item->entrada > 0;
                        $precioPaquete = $esEntrada ? $item->precio : round($item->precio * $cantidadPorMedida, 2);
                        $ocultarCosto = $esEntrada && !canManageTenant();
                    @endphp
                    <div class="ms-result-card" style="cursor: pointer;" wire:click="filtrarPorProducto({{ $item->producto_id }})" wire:key="kardex-card-{{ $item->id }}">
                        <div class="d-flex align-items-center gap-2">
                            <img src="{{ $item->producto->photo_url ?? asset('assets/images/product-placeholder.svg') }}"
                                 alt="{{ $item->producto->nombre ?? 'Producto' }}"
                                 class="rounded-3 flex-shrink-0"
                                 style="width: 48px; height: 48px; object-fit: cover; border: 1px solid var(--ms-card-border);"
                                 data-fallback="{{ asset('assets/images/product-placeholder.svg') }}">
                            <div class="min-w-0 flex-grow-1">
                                <div class="fw-bold small text-truncate">{{ $item->producto->nombre ?? 'Producto' }}</div>
                                <small class="text-muted">{{ $item->created_at->format('d/m/Y H:i') }}</small>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center small">
                            <span class="text-muted">Ant: <strong>{{ $item->anterior_formateado }}</strong></span>
                            <span class="ms-card-badge {{ $esEntrada ? 'ms-badge-efectivo' : 'ms-badge-vence' }}">
                                {{ $item->movimiento_formateado }}
                            </span>
                            <span>Saldo: <strong>{{ $item->saldo_formateado }}</strong></span>
                        </div>

                        @if($item->obs)
                            <div class="small text-muted text-truncate" title="{{ $item->obs }}">{{ $item->obs }}</div>
                        @endif

                        <div class="d-flex justify-content-between align-items-center pt-2 border-top small" style="border-color: var(--ms-divider) !important;">
                            <span class="text-muted">P/P: {{ $ocultarCosto ? '***' : 'Bs. ' . number_format($precioPaquete, 2) }}</span>
                            <strong>Total: {{ $ocultarCosto ? '***' : 'Bs. ' . number_format($item->total, 2) }}</strong>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Vista Tabla --}}
            <div class="card" x-show="viewMode === 'table'">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 64px"></th>
                                <th style="width: 96px">Fecha</th>
                                <th>Producto</th>
                                <th class="text-end" style="width: 95px">Anterior</th>
                                <th class="text-end" style="width: 95px">Ent/Sal</th>
                                <th class="text-end" style="width: 95px">Saldo</th>
                                <th class="text-end" style="width: 105px">Precio</th>
                                <th class="text-end d-none d-md-table-cell" style="width: 95px">P.Unidad</th>
                                <th class="text-end" style="width: 95px">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($kardex as $item)
                                @php
                                    $cantidadPorMedida = $item->producto->cantidad ?? 1;
                                    $colorPrecio = $item->entrada > 0 ? 'text-danger' : 'text-success';
                                    if ($item->entrada > 0) {
                                        $precioPaquete = $item->precio;
                                        $precioUnidad  = round($item->precio / ($cantidadPorMedida ?: 1), 2);
                                    } else {
                                        $precioUnidad  = $item->precio;
                                        $precioPaquete = round($item->precio * $cantidadPorMedida, 2);
                                    }
                                @endphp
                                <tr wire:click="filtrarPorProducto({{ $item->producto_id }})" style="cursor: pointer;" wire:key="kardex-row-{{ $item->id }}">
                                    <td>
                                        <img src="{{ $item->producto->photo_url }}"
                                             alt="{{ $item->producto->nombre }}" class="rounded-3"
                                             style="width: 48px; height: 48px; object-fit: cover;"
                                             data-fallback="{{ asset('assets/images/product-placeholder.svg') }}">
                                    </td>
                                    <td class="text-center text-nowrap small">
                                        <div class="fw-semibold">{{ $item->created_at->format('d/m/Y') }}</div>
                                        <small class="text-muted">{{ $item->created_at->format('H:i') }}</small>
                                    </td>
                                    <td>
                                        <strong class="small">{{ $item->producto->nombre }}</strong>
                                        @if ($item->producto->codigo)
                                            <span class="ms-1 small text-muted">#{{ $item->producto->codigo }}</span>
                                        @endif
                                        @if ($item->obs)
                                            <div class="small text-muted">{{ $item->obs }}</div>
                                        @endif
                                    </td>
                                    <td class="text-end text-nowrap small">{{ $item->anterior_formateado }}</td>
                                    <td class="text-end text-nowrap small">
                                        @if ($item->entrada > 0)
                                            <span class="text-success fw-bold">{{ $item->movimiento_formateado }}</span>
                                        @elseif($item->salida > 0)
                                            <span class="text-danger fw-bold">{{ $item->movimiento_formateado }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-end text-nowrap small"><strong>{{ $item->saldo_formateado }}</strong></td>
                                    <td class="text-end text-nowrap small">
                                        @if($item->entrada > 0 && !canManageTenant()) *** @else
                                            <span class="{{ $colorPrecio }} fw-semibold">{{ number_format($precioPaquete, 2) }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end text-nowrap small d-none d-md-table-cell">
                                        @if($item->entrada > 0 && !canManageTenant()) *** @else
                                            <span class="{{ $colorPrecio }} fw-semibold">{{ number_format($precioUnidad, 2) }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end text-nowrap small">
                                        @if($item->entrada > 0 && !canManageTenant()) *** @else
                                            <strong>{{ number_format($item->total, 2) }}</strong>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <div class="card text-center py-5">
                <div class="card-body">
                    <i class="fa-solid fa-clipboard-list fa-3x text-muted opacity-50 mb-2"></i>
                    <p class="text-muted mb-0">No se encontraron movimientos en kardex</p>
                </div>
            </div>
        @endif

        @include('partials.mobile-load-more', ['results' => $kardex, 'label' => 'registros'])
    </div>

    @include('partials.paginate-bar', ['results' => $kardex, 'storageKey' => 'kardex'])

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
</div>
