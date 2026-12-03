<div>
    <div class="ms-action-bar">
        <h1 class="ms-action-title">
            <i class="fa-solid fa-user-gear"></i>
            <span>Usuarios</span>
        </h1>
        <div class="ms-action-buttons">
            <button type="button" class="ms-icon-btn btn-primary-ms" wire:click="create" title="Nuevo Usuario">
                <i class="fa-solid fa-plus"></i>
                <span class="d-none d-sm-inline">Nuevo Usuario</span>
            </button>
        </div>
    </div>

    <div class="ms-results-scrollable">
        @if($usuarios->count() > 0)
            <div class="ms-card-grid">
                @foreach($usuarios as $usuario)
                    @php $role = $usuario->tenants->first()?->pivot?->role ?? 'user'; @endphp
                    <div class="ms-result-card" wire:key="usr-{{ $usuario->id }}">
                        <div class="d-flex align-items-center gap-2">
                            <img src="{{ $usuario->imagen ? Storage::url($usuario->imagen) : asset('assets/images/profile.png') }}"
                                 alt="{{ $usuario->name }}"
                                 class="rounded-circle flex-shrink-0"
                                 style="width: 48px; height: 48px; object-fit: cover; border: 2px solid var(--ms-primary);">
                            <div class="min-w-0 flex-grow-1">
                                <div class="fw-bold text-truncate" style="font-size: 0.9rem;">{{ $usuario->name }}</div>
                                <div class="small text-muted text-truncate">
                                    <i class="fa-solid fa-phone me-1"></i>{{ $usuario->celular }}
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center pt-2 border-top" style="border-color: var(--ms-divider) !important;">
                            <div>
                                @if ($role === 'landlord')
                                    <span class="badge bg-danger"><i class="fa-solid fa-crown me-1"></i>Landlord</span>
                                @elseif ($role === 'tenant')
                                    <span class="badge bg-primary"><i class="fa-solid fa-user-tie me-1"></i>Admin</span>
                                @else
                                    <span class="badge bg-secondary"><i class="fa-solid fa-user me-1"></i>Operador</span>
                                @endif
                            </div>

                            <div class="d-flex gap-1">
                                <button type="button" class="ms-micro-btn warning" wire:click="confirmResetPin({{ $usuario->id }})" title="Resetear PIN y enviar por WhatsApp">
                                    <i class="fa-solid fa-key"></i>
                                </button>
                                <button type="button" class="ms-micro-btn" wire:click="edit({{ $usuario->id }})" title="Editar">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                <button type="button" class="ms-micro-btn danger" wire:click="confirmDeleteUsuario({{ $usuario->id }})" title="Eliminar">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="card text-center py-5">
                <div class="card-body">
                    <i class="fa-solid fa-user-slash fa-3x mb-3 text-muted opacity-50"></i>
                    <p class="h6 text-muted mb-2">No se encontraron usuarios</p>
                    <button type="button" class="btn btn-sm btn-primary" wire:click="create">
                        <i class="fa-solid fa-plus me-1"></i>Nuevo Usuario
                    </button>
                </div>
            </div>
        @endif

        @include('partials.mobile-load-more', ['results' => $usuarios, 'label' => 'usuarios'])
    </div>

    @include('partials.paginate-bar', ['results' => $usuarios, 'storageKey' => 'usuarios'])

    <!-- Modal para Crear/Editar Usuario -->
    @if ($mostrarModal)
        <div class="modal fade show d-block" tabindex="-1" role="dialog" aria-labelledby="modalcrud"
            style="background-color: rgba(0,0,0,0.5);">
            <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ $editMode ? 'Editar Usuario' : 'Nuevo Usuario' }}</h5>
                        <button type="button" class="btn-close" wire:click="closeModal"></button>
                    </div>
                    <div class="modal-body">
                        <form wire:submit.prevent="save">
                            <div class="row">
                                <!-- Columna Izquierda: Imagen -->
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Foto de Perfil</label>
                                        <div class="image-upload-area" onclick="document.getElementById('imagen').click()"
                                            ondrop="handleDrop(event)" ondragover="handleDragOver(event)"
                                            ondragleave="handleDragLeave(event)"
                                            style="border: 2px dashed #ccc; border-radius: 8px; padding: 15px; text-align: center; cursor: pointer; height: 100%; min-height: 300px; display: flex; align-items: center; justify-content: center; background-color: #f8f9fa;">
                                            @if ($imagen)
                                                <img src="{{ $imagen->temporaryUrl() }}" alt="Preview"
                                                    style="max-width: 100%; max-height: 280px; object-fit: contain; border-radius: 8px;">
                                            @elseif ($editMode && isset($usuario_actual_imagen))
                                                <img src="{{ Storage::url($usuario_actual_imagen) }}" alt="Usuario"
                                                    style="max-width: 100%; max-height: 280px; object-fit: contain; border-radius: 8px;">
                                            @else
                                                <div class="text-muted">
                                                    <i class="fa-solid fa-user-circle fa-4x mb-2"></i>
                                                    <p class="mb-0 small">Arrastra una imagen aquí</p>
                                                    <p class="mb-0 small">o haz clic para seleccionar</p>
                                                </div>
                                            @endif
                                        </div>
                                        <input type="file" class="d-none @error('imagen') is-invalid @enderror"
                                            id="imagen" accept="image/*"
                                            @change="window.misocioSubirImagenLivewire ? window.misocioSubirImagenLivewire($event.target, $wire, 'imagen', { maxWidth: 600, maxHeight: 600 }) : $wire.upload('imagen', $event.target.files[0])">
                                        @error('imagen')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <!-- Columna Derecha: Formulario -->
                                <div class="col-md-8">
                                    <!-- Nombre -->
                                    <div class="mb-3">
                                        <label for="name" class="form-label">Nombre Completo <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control @error('name') is-invalid @enderror"
                                            wire:model="name" id="name" placeholder="Ej: Juan Pérez García">
                                        @error('name')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <!-- Celular -->
                                    <div class="mb-3">
                                        <label for="celular" class="form-label">Celular (8 dígitos) <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control @error('celular') is-invalid @enderror"
                                            wire:model="celular" id="celular" placeholder="Ej: 71234567" maxlength="8">
                                        @error('celular')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <!-- Rol -->
                                    <div class="mb-3">
                                        <label for="role" class="form-label">Rol <span class="text-danger">*</span></label>
                                        <select class="form-select @error('role') is-invalid @enderror" wire:model="role" id="role">
                                            <option value="">Seleccione un rol</option>
                                            <option value="user">Usuario (Operador)</option>
                                            <option value="tenant">Admin (Administrador)</option>
                                        </select>
                                        @error('role')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                        <small class="form-text text-muted">
                                            <strong>Usuario:</strong> Solo puede gestionar ventas y préstamos.<br>
                                            <strong>Admin:</strong> Control total del tenant (productos, usuarios, ventas, etc.).
                                        </small>
                                    </div>

                                </div>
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

