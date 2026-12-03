<div x-data="{ viewMode: localStorage.getItem('ms_view_hospedajes') || 'table', setView(m) { this.viewMode = m; localStorage.setItem('ms_view_hospedajes', m); } }">
    <div class="ms-action-bar">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <h1 class="ms-action-title">
                <i class="fa-solid fa-book"></i>
                <span>Historial de Hospedajes</span>
            </h1>
            <select class="form-select form-select-sm" style="width: auto; min-width: 150px;" wire:model.live="filtroEstado">
                <option value="">Todos los estados</option>
                <option value="activo">Activo</option>
                <option value="finalizado">Finalizado</option>
                <option value="cancelado">Cancelado</option>
            </select>
        </div>
        <div class="ms-action-buttons">
            <div class="ms-view-switch" title="Cambiar vista">
                <button type="button" :class="{ 'active': viewMode === 'cards' }" @click="setView('cards')" title="Tarjetas">
                    <i class="fa-solid fa-grip"></i>
                </button>
                <button type="button" :class="{ 'active': viewMode === 'table' }" @click="setView('table')" title="Tabla">
                    <i class="fa-solid fa-table-list"></i>
                </button>
            </div>
            <a href="{{ route('habitaciones') }}" class="ms-icon-btn btn-primary-ms">
                <i class="fa-solid fa-door-open"></i>
                <span class="d-none d-sm-inline">Habitaciones</span>
            </a>
        </div>
    </div>

    <div class="ms-results-scrollable">
        @if($hospedajes->count() > 0)
            {{-- Vista Tarjetas --}}
            <div class="ms-card-grid" x-show="viewMode === 'cards'" x-cloak>
                @foreach($hospedajes as $hosp)
                    <div class="ms-result-card" wire:key="hosp-card-{{ $hosp->id }}">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold">#{{ $hosp->numero_folio }}</span>
                            @if($hosp->estado === 'activo')
                                <span class="badge bg-danger">Activo</span>
                            @elseif($hosp->estado === 'finalizado')
                                <span class="badge bg-success">Finalizado</span>
                            @else
                                <span class="badge bg-secondary">Cancelado</span>
                            @endif
                        </div>

                        <div class="fw-semibold small text-truncate">
                            <i class="fa-solid fa-user me-1 text-primary"></i>{{ $hosp->cliente?->nombre ?? 'Sin huésped' }}
                        </div>

                        <div class="d-flex flex-wrap gap-1">
                            @foreach($hosp->habitaciones as $hh)
                                <span class="ms-chip"><i class="fa-solid fa-door-closed"></i> Hab. {{ $hh->habitacion?->numero }}</span>
                            @endforeach
                        </div>

                        <div class="small text-muted">
                            <div><i class="fa-solid fa-right-to-bracket me-1"></i>{{ $hosp->fecha_entrada?->format('d/m/Y H:i') ?? '—' }}</div>
                            <div><i class="fa-solid fa-right-from-bracket me-1"></i>{{ $hosp->fecha_salida_real?->format('d/m/Y H:i') ?? ($hosp->fecha_salida_estimada?->format('d/m/Y H:i') ?? '—') }}</div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center pt-2 border-top" style="border-color: var(--ms-divider) !important;">
                            <strong class="text-success">Bs. {{ number_format($hosp->total, 2) }}</strong>
                            <button type="button" class="ms-micro-btn" wire:click="verDetalles({{ $hosp->id }})" title="Ver detalles">
                                <i class="fa-solid fa-eye"></i>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Vista Tabla --}}
            <div class="card" x-show="viewMode === 'table'">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>Folio</th>
                                <th>Huésped</th>
                                <th>Habitación(es)</th>
                                <th>Entrada</th>
                                <th>Salida</th>
                                <th>Total</th>
                                <th>Estado</th>
                                <th class="text-center">Detalle</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($hospedajes as $hosp)
                                <tr wire:key="hosp-row-{{ $hosp->id }}">
                                    <td class="fw-semibold small">#{{ $hosp->numero_folio }}</td>
                                    <td class="small">{{ $hosp->cliente?->nombre ?? '—' }}</td>
                                    <td class="small">
                                        @foreach($hosp->habitaciones as $hh)
                                            <span class="badge bg-secondary">{{ $hh->habitacion?->numero }}</span>
                                        @endforeach
                                    </td>
                                    <td class="small text-nowrap">{{ $hosp->fecha_entrada?->format('d/m/Y H:i') ?? '—' }}</td>
                                    <td class="small text-nowrap">{{ $hosp->fecha_salida_real?->format('d/m/Y H:i') ?? ($hosp->fecha_salida_estimada?->format('d/m/Y H:i') ?? '—') }}</td>
                                    <td class="fw-semibold small text-success text-nowrap">Bs. {{ number_format($hosp->total, 2) }}</td>
                                    <td>
                                        @if($hosp->estado === 'activo')
                                            <span class="badge bg-danger">Activo</span>
                                        @elseif($hosp->estado === 'finalizado')
                                            <span class="badge bg-success">Finalizado</span>
                                        @else
                                            <span class="badge bg-secondary">Cancelado</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="ms-micro-btn" wire:click="verDetalles({{ $hosp->id }})" title="Ver detalles">
                                            <i class="fa-solid fa-eye"></i>
                                        </button>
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
                    <i class="fa-solid fa-inbox fa-3x text-muted opacity-50 mb-2"></i>
                    <p class="text-muted mb-0">No hay hospedajes registrados</p>
                </div>
            </div>
        @endif

        @include('partials.mobile-load-more', ['results' => $hospedajes, 'label' => 'hospedajes'])
    </div>

    @include('partials.paginate-bar', ['results' => $hospedajes, 'storageKey' => 'hospedajes'])

    <!-- ═══════════════════════ MODAL DETALLES ═══════════════════════ -->
    @if($mostrarModal && $hospedajeSeleccionado)
    <div class="modal fade show d-block" tabindex="-1" style="background:rgba(0,0,0,.5);">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="fa-solid fa-hotel me-2"></i>
                        Folio #{{ $hospedajeSeleccionado->numero_folio }}
                        — {{ $hospedajeSeleccionado->cliente?->nombre ?? 'Sin cliente' }}
                    </h5>
                    <button type="button" class="btn-close btn-close-white" wire:click="cerrarModal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <p class="mb-1 small"><strong>Registrado por:</strong> {{ $hospedajeSeleccionado->user?->name }}</p>
                            <p class="mb-1 small"><strong>Entrada:</strong> {{ $hospedajeSeleccionado->fecha_entrada?->format('d/m/Y H:i') }}</p>
                            <p class="mb-1 small"><strong>Salida:</strong> {{ $hospedajeSeleccionado->fecha_salida_real?->format('d/m/Y H:i') ?? 'En curso' }}</p>
                            <p class="mb-1 small"><strong>Personas:</strong> {{ $hospedajeSeleccionado->numero_personas }}</p>
                            @if($hospedajeSeleccionado->observaciones)
                            <p class="mb-1 small"><strong>Obs:</strong> {{ $hospedajeSeleccionado->observaciones }}</p>
                            @endif
                        </div>
                        <div class="col-md-6">
                            <p class="mb-1 small"><strong>Efectivo:</strong> Bs. {{ number_format($hospedajeSeleccionado->efectivo, 2) }}</p>
                            <p class="mb-1 small"><strong>QR/Online:</strong> Bs. {{ number_format($hospedajeSeleccionado->online, 2) }}</p>
                            <p class="mb-1 small"><strong>Crédito:</strong> Bs. {{ number_format($hospedajeSeleccionado->credito, 2) }}</p>
                            <p class="mb-0 fw-bold text-success"><strong>TOTAL:</strong> Bs. {{ number_format($hospedajeSeleccionado->total, 2) }}</p>
                        </div>
                    </div>

                    <hr>
                    <h6 class="fw-semibold"><i class="fa-solid fa-door-open me-1"></i>Habitaciones</h6>
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th class="small">Habitación</th>
                                <th class="small">Modalidad</th>
                                <th class="small">Unidades</th>
                                <th class="small">Precio unit.</th>
                                <th class="small">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($hospedajeSeleccionado->habitaciones as $hh)
                            <tr>
                                <td class="small">{{ $hh->habitacion?->numero }} — {{ $hh->habitacion?->tipoHabitacion?->nombre }}</td>
                                <td class="small text-capitalize">{{ $hh->modalidad }}</td>
                                <td class="small">{{ $hh->unidades }}</td>
                                <td class="small">Bs. {{ number_format($hh->precio_unitario, 2) }}</td>
                                <td class="small fw-semibold">Bs. {{ number_format($hh->subtotal, 2) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" wire:click="cerrarModal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
