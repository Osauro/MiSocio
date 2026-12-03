<div x-data="{ viewMode: localStorage.getItem('ms_view_movimientos') || 'table', setView(m) { this.viewMode = m; localStorage.setItem('ms_view_movimientos', m); } }">
    <div class="ms-action-bar">
        <h1 class="ms-action-title">
            <i class="fa-solid fa-file-invoice-dollar"></i>
            <span>Movimientos</span>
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
            @if(canManageTenant())
                <button type="button" class="ms-icon-btn btn-primary-ms" wire:click="create" title="Nuevo Movimiento">
                    <i class="fa-solid fa-plus"></i>
                    <span class="d-none d-sm-inline">Nuevo</span>
                </button>
            @endif
        </div>
    </div>

    <div class="ms-results-scrollable">
        {{-- KPI Cards --}}
        <div class="row g-2 mb-3">
            <div class="col-4">
                <div class="card border-0 h-100" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: #fff;">
                    <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center">
                        <div class="min-w-0">
                            <div class="opacity-75" style="font-size: 0.72rem;">Ingresos</div>
                            <div class="fw-bold text-truncate" style="font-size: 1.05rem;">Bs. {{ number_format($totalIngresos, 2) }}</div>
                        </div>
                        <i class="fa-solid fa-arrow-trend-up fa-lg opacity-75 d-none d-sm-inline"></i>
                    </div>
                </div>
            </div>
            <div class="col-4">
                <div class="card border-0 h-100" style="background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); color: #fff;">
                    <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center">
                        <div class="min-w-0">
                            <div class="opacity-75" style="font-size: 0.72rem;">Egresos</div>
                            <div class="fw-bold text-truncate" style="font-size: 1.05rem;">Bs. {{ number_format($totalEgresos, 2) }}</div>
                        </div>
                        <i class="fa-solid fa-arrow-trend-down fa-lg opacity-75 d-none d-sm-inline"></i>
                    </div>
                </div>
            </div>
            <div class="col-4">
                <div class="card border-0 h-100" style="background: var(--ms-primary-gradient); color: #fff;">
                    <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center">
                        <div class="min-w-0">
                            <div class="opacity-75" style="font-size: 0.72rem;">Saldo Actual</div>
                            <div class="fw-bold text-truncate" style="font-size: 1.05rem;">Bs. {{ number_format($saldoActual, 2) }}</div>
                        </div>
                        <i class="fa-solid fa-wallet fa-lg opacity-75 d-none d-sm-inline"></i>
                    </div>
                </div>
            </div>
        </div>

        @if($movimientos->count() > 0)
            {{-- Vista Tarjetas --}}
            <div class="ms-card-grid" x-show="viewMode === 'cards'" x-cloak>
                @foreach($movimientos as $movimiento)
                    @php $esIngreso = $movimiento->ingreso > 0; @endphp
                    <div class="ms-result-card" wire:key="mov-card-{{ $movimiento->id }}">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="ms-card-badge {{ $esIngreso ? 'ms-badge-efectivo' : 'ms-badge-vence' }}">
                                <i class="fa-solid {{ $esIngreso ? 'fa-arrow-up' : 'fa-arrow-down' }}"></i>
                                {{ $esIngreso ? '+' : '-' }} Bs. {{ number_format($esIngreso ? $movimiento->ingreso : $movimiento->egreso, 2) }}
                            </span>
                            <small class="text-muted">{{ $movimiento->created_at->format('d/m H:i') }}</small>
                        </div>
                        <div class="small fw-semibold">{{ $movimiento->detalle ?: 'Sin detalle' }}</div>
                        <div class="d-flex justify-content-between align-items-center pt-2 border-top small" style="border-color: var(--ms-divider) !important;">
                            <span class="text-muted text-truncate"><i class="fa-solid fa-user me-1"></i>{{ $movimiento->user->name ?? 'Usuario' }}</span>
                            <strong class="text-primary">Saldo: Bs. {{ number_format($movimiento->saldo, 2) }}</strong>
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
                                <th class="text-center" style="width: 100px;">Fecha</th>
                                <th>Detalle</th>
                                <th class="text-end" style="width: 140px;">Monto</th>
                                <th class="text-end" style="width: 140px;">Saldo</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($movimientos as $movimiento)
                                <tr wire:key="mov-row-{{ $movimiento->id }}">
                                    <td class="text-center text-nowrap">
                                        <div class="fw-semibold small">{{ $movimiento->created_at->format('d/m/Y') }}</div>
                                        <small class="text-muted">{{ $movimiento->created_at->format('H:i') }}</small>
                                    </td>
                                    <td>
                                        <small class="text-muted d-block">{{ $movimiento->user->name ?? 'Usuario' }}</small>
                                        <span>{{ $movimiento->detalle }}</span>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        @if ($movimiento->ingreso > 0)
                                            <span class="text-success fw-bold">+ Bs. {{ number_format($movimiento->ingreso, 2) }}</span>
                                        @else
                                            <span class="text-danger fw-bold">- Bs. {{ number_format($movimiento->egreso, 2) }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end text-nowrap fw-bold">
                                        Bs. {{ number_format($movimiento->saldo, 2) }}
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
                    <i class="fa-solid fa-file-invoice-dollar fa-3x text-muted opacity-50 mb-2"></i>
                    <p class="text-muted mb-0">No hay movimientos registrados</p>
                </div>
            </div>
        @endif

        @include('partials.mobile-load-more', ['results' => $movimientos, 'label' => 'movimientos'])
    </div>

    @include('partials.paginate-bar', ['results' => $movimientos, 'storageKey' => 'movimientos'])

    <!-- Modal para Registrar Movimiento -->
    @if ($mostrarModal)
        <div class="modal fade show d-block" tabindex="-1" role="dialog" aria-labelledby="modalcrud"
            style="background-color: rgba(0,0,0,0.5);">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Registrar Movimiento</h5>
                        <button type="button" class="btn-close" wire:click="closeModal"></button>
                    </div>
                    <div class="modal-body">
                        <form wire:submit.prevent="save">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Tipo de Movimiento</label>
                                <div class="d-flex gap-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" wire:model="tipo" value="ingreso"
                                            id="tipoIngreso">
                                        <label class="form-check-label" for="tipoIngreso">
                                            <i class="fa-solid fa-arrow-up text-success"></i> Ingreso
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" wire:model="tipo" value="egreso"
                                            id="tipoEgreso">
                                        <label class="form-check-label" for="tipoEgreso">
                                            <i class="fa-solid fa-arrow-down text-danger"></i> Egreso
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Detalle</label>
                                <input type="text" class="form-control @error('detalle') is-invalid @enderror"
                                    wire:model="detalle" placeholder="Descripción del movimiento">
                                @error('detalle')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Monto (Bs.)</label>
                                <input type="number" step="0.01"
                                    class="form-control @error('monto') is-invalid @enderror" wire:model="monto"
                                    placeholder="0.00">
                                @error('monto')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="d-flex gap-2 justify-content-end">
                                <button type="button" class="btn btn-secondary"
                                    wire:click="closeModal">Cancelar</button>
                                <button type="submit" class="btn btn-primary">Guardar</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif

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

