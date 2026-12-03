<div>
    <div class="ms-action-bar">
        <h1 class="ms-action-title">
            <i class="fa-solid fa-layer-group"></i>
            <span>Categorías</span>
        </h1>
        <div class="ms-action-buttons">
            <button type="button" class="ms-icon-btn btn-primary-ms" wire:click="create" title="Nueva Categoría">
                <i class="fa-solid fa-plus"></i>
                <span class="d-none d-sm-inline">Nueva Categoría</span>
            </button>
        </div>
    </div>

    <div class="ms-results-scrollable">
        @if($categorias->count() > 0)
            <div class="ms-card-grid">
                @foreach($categorias as $categoria)
                    <div class="ms-result-card" wire:key="cat-{{ $categoria->id }}">
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <div class="d-flex align-items-center gap-2 min-w-0">
                                @if ($categoria->imagen)
                                    <img src="{{ Storage::url($categoria->imagen) }}" alt="{{ $categoria->nombre }}"
                                         class="rounded-3 flex-shrink-0"
                                         style="width: 52px; height: 52px; object-fit: cover; border: 1px solid var(--ms-card-border);">
                                @else
                                    <div class="ms-card-avatar" style="width: 52px; height: 52px; font-size: 1.2rem;">
                                        <i class="fa-solid fa-layer-group"></i>
                                    </div>
                                @endif
                                <div class="min-w-0">
                                    <div class="fw-bold text-truncate" style="font-size: 0.92rem;" title="{{ $categoria->nombre }}">
                                        {{ $categoria->nombre }}
                                    </div>
                                    <span class="ms-chip mt-1">
                                        <i class="fa-solid fa-box text-primary"></i>
                                        {{ $categoria->productos_count ?? 0 }} producto(s)
                                    </span>
                                </div>
                            </div>

                            <div class="d-flex gap-1 flex-shrink-0">
                                <button type="button" class="ms-micro-btn" wire:click="edit({{ $categoria->id }})" title="Editar">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                <button type="button" class="ms-micro-btn danger" wire:click="confirmDeleteCategoria({{ $categoria->id }})" title="Eliminar">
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
                    <i class="fa-solid fa-folder-open fa-3x mb-3 text-muted opacity-50"></i>
                    <p class="h6 text-muted mb-2">No se encontraron categorías</p>
                    <button type="button" class="btn btn-sm btn-primary" wire:click="create">
                        <i class="fa-solid fa-plus me-1"></i>Nueva Categoría
                    </button>
                </div>
            </div>
        @endif

        @include('partials.mobile-load-more', ['results' => $categorias, 'label' => 'categorías'])
    </div>

    @include('partials.paginate-bar', ['results' => $categorias, 'storageKey' => 'categorias'])

    <!-- Modal para Crear/Editar Categoría -->
    @if ($mostrarModal)
        <div class="modal fade show d-block" tabindex="-1" role="dialog" aria-labelledby="modalcrud"
            style="background-color: rgba(0,0,0,0.5);">
            <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ $editMode ? 'Editar Categoría' : 'Nueva Categoría' }}</h5>
                        <button type="button" class="btn-close" wire:click="closeModal"></button>
                    </div>
                    <div class="modal-body">
                        <form wire:submit.prevent="save">
                            <div class="row">
                                <!-- Columna Izquierda: Imagen -->
                                <div class="col-md-5">
                                    <div class="mb-3">
                                        <label class="form-label">Imagen</label>
                                        <div class="image-upload-area" onclick="document.getElementById('imagen').click()"
                                            ondrop="handleDrop(event)" ondragover="handleDragOver(event)"
                                            ondragleave="handleDragLeave(event)"
                                            style="border: 2px dashed #ccc; border-radius: 8px; padding: 20px; text-align: center; cursor: pointer; min-height: 200px; display: flex; align-items: center; justify-content: center; background-color: #f8f9fa;">
                                            @if ($imagen)
                                                <img src="{{ $imagen->temporaryUrl() }}" alt="Preview"
                                                    style="max-width: 100%; max-height: 180px; object-fit: contain; border-radius: 4px;">
                                            @elseif ($editMode && isset($categoria_actual_imagen))
                                                <img src="{{ Storage::url($categoria_actual_imagen) }}" alt="Categoría"
                                                    style="max-width: 100%; max-height: 180px; object-fit: contain; border-radius: 4px;">
                                            @else
                                                <div class="text-muted">
                                                    <i class="fa-solid fa-cloud-arrow-up fa-3x mb-3 d-block"></i>
                                                    <p class="mb-1 fw-semibold">Arrastra una imagen aquí</p>
                                                    <p class="mb-0 small">o haz clic para seleccionar</p>
                                                </div>
                                            @endif
                                        </div>
                                        <input type="file" class="d-none @error('imagen') is-invalid @enderror"
                                            id="imagen" accept="image/*"
                                            @change="window.misocioSubirImagenLivewire ? window.misocioSubirImagenLivewire($event.target, $wire, 'imagen', { maxWidth: 800, maxHeight: 800 }) : $wire.upload('imagen', $event.target.files[0])">
                                        @error('imagen')
                                            <div class="invalid-feedback d-block mt-2">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <!-- Columna Derecha: Formulario -->
                                <div class="col-md-7">
                                    <!-- Nombre -->
                                    <div class="mb-3">
                                        <label for="nombre" class="form-label">Nombre <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control @error('nombre') is-invalid @enderror"
                                            wire:model="nombre" id="nombre" placeholder="Ej: Bebidas, Snacks, Licores..." autofocus>
                                        @error('nombre')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="alert alert-info mb-0">
                                        <h6 class="alert-heading mb-2">
                                            <i class="fa-solid fa-lightbulb me-1"></i>
                                            Información
                                        </h6>
                                        <ul class="mb-0 ps-3 small">
                                            <li>El nombre es obligatorio</li>
                                            <li>La imagen es opcional pero recomendada</li>
                                            <li>Las imágenes se redimensionan automáticamente a 512x512 px en formato JPG optimizado</li>
                                        </ul>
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

