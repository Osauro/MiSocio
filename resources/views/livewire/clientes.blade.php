<div x-data="{ viewMode: localStorage.getItem('ms_view_clientes') || 'cards', setView(m) { this.viewMode = m; localStorage.setItem('ms_view_clientes', m); } }">
    <div class="ms-action-bar">
        <h1 class="ms-action-title">
            <i class="fa-solid fa-users"></i>
            <span>Clientes</span>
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
            <button type="button" class="ms-icon-btn btn-primary-ms" wire:click="create" title="Nuevo Cliente">
                <i class="fa-solid fa-plus"></i>
                <span class="d-none d-sm-inline">Nuevo Cliente</span>
            </button>
        </div>
    </div>

    <div class="ms-results-scrollable">
        @if($clientes->count() > 0)
            {{-- Vista Tarjetas --}}
            <div class="ms-card-grid" x-show="viewMode === 'cards'">
                @foreach($clientes as $cliente)
                    @php
                        $iniciales = strtoupper(mb_substr(trim($cliente->nombre ?: 'C'), 0, 2));
                        $telLimpio = preg_replace('/\D+/', '', (string) ($cliente->celular ?? ''));
                        $waNum = strlen($telLimpio) === 8 ? ('591' . $telLimpio) : $telLimpio;
                    @endphp
                    <div class="ms-result-card" wire:key="cliente-card-{{ $cliente->id }}">
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <div class="d-flex align-items-center gap-2 min-w-0">
                                <div class="ms-card-avatar">{{ $iniciales }}</div>
                                <div class="min-w-0">
                                    <div class="fw-bold text-truncate" style="font-size: 0.9rem;" title="{{ $cliente->nombre }}">
                                        {{ $cliente->nombre }}
                                    </div>
                                    <div class="small text-muted text-truncate">
                                        <i class="fa-solid fa-phone me-1"></i>{{ $cliente->celular ?: 'Sin celular' }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-1">
                            @if($cliente->nit)
                                <span class="ms-chip"><i class="fa-solid fa-id-card"></i> {{ $cliente->nit }}</span>
                            @endif
                            @if($cliente->correo)
                                <span class="ms-chip text-truncate" style="max-width: 100%;"><i class="fa-solid fa-envelope"></i> {{ $cliente->correo }}</span>
                            @endif
                        </div>

                        <div class="d-flex justify-content-end gap-1 pt-2 border-top mt-auto" style="border-color: var(--ms-divider) !important;">
                            @if($waNum)
                                <a href="https://wa.me/{{ $waNum }}" target="_blank" rel="noopener" class="ms-micro-btn success" title="Escribir por WhatsApp">
                                    <i class="fa-brands fa-whatsapp"></i>
                                </a>
                            @endif
                            <button type="button" class="ms-micro-btn" wire:click="edit({{ $cliente->id }})" title="Editar">
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            <button type="button" class="ms-micro-btn danger" wire:click="confirmDeleteCliente({{ $cliente->id }})" title="Eliminar">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Vista Tabla --}}
            <div class="card" x-show="viewMode === 'table'" x-cloak>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Cliente</th>
                                <th>Celular</th>
                                <th class="d-none d-md-table-cell">NIT / CI</th>
                                <th class="d-none d-lg-table-cell">Correo</th>
                                <th class="text-end" style="width: 120px;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($clientes as $cliente)
                                @php
                                    $telLimpio = preg_replace('/\D+/', '', (string) ($cliente->celular ?? ''));
                                    $waNum = strlen($telLimpio) === 8 ? ('591' . $telLimpio) : $telLimpio;
                                @endphp
                                <tr wire:key="cliente-row-{{ $cliente->id }}">
                                    <td class="fw-semibold">{{ $cliente->nombre }}</td>
                                    <td>{{ $cliente->celular ?: '—' }}</td>
                                    <td class="d-none d-md-table-cell">{{ $cliente->nit ?: '—' }}</td>
                                    <td class="d-none d-lg-table-cell">{{ $cliente->correo ?: '—' }}</td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            @if($waNum)
                                                <a href="https://wa.me/{{ $waNum }}" target="_blank" rel="noopener" class="ms-micro-btn success" title="WhatsApp">
                                                    <i class="fa-brands fa-whatsapp"></i>
                                                </a>
                                            @endif
                                            <button type="button" class="ms-micro-btn" wire:click="edit({{ $cliente->id }})" title="Editar">
                                                <i class="fa-solid fa-pen"></i>
                                            </button>
                                            <button type="button" class="ms-micro-btn danger" wire:click="confirmDeleteCliente({{ $cliente->id }})" title="Eliminar">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </div>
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
                    <i class="fa-solid fa-users fa-3x mb-3 text-muted opacity-50"></i>
                    <p class="h6 text-muted mb-2">No se encontraron clientes</p>
                    <button type="button" class="btn btn-sm btn-primary" wire:click="create">
                        <i class="fa-solid fa-plus me-1"></i>Nuevo Cliente
                    </button>
                </div>
            </div>
        @endif

        @include('partials.mobile-load-more', ['results' => $clientes, 'label' => 'clientes'])
    </div>

    @include('partials.paginate-bar', ['results' => $clientes, 'storageKey' => 'clientes'])

    <!-- Modal para Crear/Editar Cliente -->
    @if ($mostrarModal)
        <div class="modal fade show d-block" tabindex="-1" role="dialog" aria-labelledby="modalcrud"
            style="background-color: rgba(0,0,0,0.5);">
            <div class="modal-dialog modal-dialog-centered" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">{{ $editMode ? 'Editar Cliente' : 'Nuevo Cliente' }}</h5>
                            <button type="button" class="btn-close" wire:click="closeModal"></button>
                        </div>
                        <div class="modal-body">
                            <form wire:submit.prevent="save">
                                <!-- Nombre -->
                                <div class="mb-3">
                                    <label for="nombre" class="form-label">Nombre Completo <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('nombre') is-invalid @enderror"
                                        wire:model="nombre" id="nombre"
                                        placeholder="Ej: Juan Pérez García" autofocus>
                                    @error('nombre')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="row">
                                    <!-- Celular -->
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="celular" class="form-label">Celular <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control @error('celular') is-invalid @enderror"
                                                wire:model="celular" id="celular"
                                                placeholder="Ej: 71234567">
                                            @error('celular')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>

                                    <!-- NIT -->
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="nit" class="form-label">NIT / CI</label>
                                            <input type="text" class="form-control @error('nit') is-invalid @enderror"
                                                wire:model="nit" id="nit"
                                                placeholder="Ej: 1234567-1A">
                                            @error('nit')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>

                                <!-- Correo -->
                                <div class="mb-3">
                                    <label for="correo" class="form-label">Correo Electrónico</label>
                                    <input type="email" class="form-control @error('correo') is-invalid @enderror"
                                        wire:model="correo" id="correo"
                                        placeholder="Ej: cliente@ejemplo.com">
                                    @error('correo')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </form>
                    </div>
                    <div class="modal-footer">
                        <!-- Botones normales (ocultar durante procesamiento) -->
                        <div wire:loading.remove>
                            <button type="button" class="btn btn-secondary" wire:click="closeModal">Cancelar</button>
                            <button type="button" class="btn btn-primary" wire:click="save">
                                {{ $editMode ? 'Actualizar' : 'Guardar' }}
                            </button>
                        </div>

                        <!-- Botón de procesando (mostrar solo durante procesamiento) -->
                        <div wire:loading>
                            <button type="button" class="btn btn-primary" disabled>
                                <span class="spinner-border spinner-border-sm me-2" role="status"
                                    aria-hidden="true"></span>
                                Procesando...
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

