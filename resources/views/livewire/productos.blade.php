<div>
    {{-- Action Bar estilo FADI --}}
    <div class="ms-action-bar">
        <h1 class="ms-action-title">
            <i class="fa-solid fa-box"></i>
            <span>Productos</span>
        </h1>
        <div class="ms-action-buttons">
            <button type="button" class="ms-icon-btn btn-primary-ms" wire:click="create" title="Nuevo Producto">
                <i class="fa-solid fa-plus"></i>
                <span class="d-none d-sm-inline">Nuevo Producto</span>
            </button>
        </div>
    </div>

    <div class="ms-results-scrollable">
        @if($productos->count() > 0)
            <div class="ms-product-grid">
                @foreach($productos as $producto)
                    @php
                        $sinStock = !$producto->trashed() && $producto->control && $producto->stock == 0;
                        $stockBajo = !$producto->trashed() && $producto->stock_bajo;
                        $stockClass = $sinStock ? 'ms-stock-zero' : ($stockBajo ? 'ms-stock-low' : 'ms-stock-high');
                    @endphp
                    <div class="ms-product-card {{ $producto->trashed() ? 'opacity-75' : '' }}"
                         style="{{ ($producto->trashed() || $sinStock) ? 'border-color: var(--ms-danger) !important;' : ($stockBajo ? 'border-color: var(--ms-warning) !important;' : '') }}"
                         wire:key="prod-{{ $producto->id }}">

                        <div class="ms-product-card-body">
                            {{-- Imagen + acciones rápidas debajo --}}
                            <div class="d-flex flex-column align-items-center gap-2 flex-shrink-0">
                                <img src="{{ $producto->photo_url }}"
                                     alt="{{ $producto->nombre }}"
                                     class="ms-product-thumb"
                                     style="cursor: pointer;"
                                     data-fallback="{{ asset('assets/images/product-placeholder.svg') }}"
                                     x-on:click="$dispatch('mostrarKardex', { productoId: {{ $producto->id }} })"
                                     title="Clic para ver Kardex">

                                <div class="d-flex gap-1">
                                    @if($producto->trashed())
                                        <button type="button" class="ms-micro-btn success" wire:click="restaurar({{ $producto->id }})" title="Restaurar Producto">
                                            <i class="fa-solid fa-rotate-left"></i>
                                        </button>
                                    @else
                                        <button type="button" class="ms-micro-btn" wire:click="edit({{ $producto->id }})" title="Editar">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                        @if($producto->control)
                                            <button type="button" class="ms-micro-btn success" wire:click="abrirModalStock({{ $producto->id }})" title="Ajustar stock">
                                                <i class="fa-solid fa-boxes-stacked"></i>
                                            </button>
                                        @endif
                                        <button type="button" class="ms-micro-btn danger" wire:click="confirmDeleteProduct({{ $producto->id }})" title="Eliminar">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    @endif
                                </div>
                            </div>

                            {{-- Información principal --}}
                            <div class="flex-grow-1 min-w-0 d-flex flex-column justify-content-between gap-1">
                                <div>
                                    <h6 class="fw-bold mb-1 text-truncate" title="{{ $producto->nombre }}" style="font-size: 0.92rem;">
                                        {{ $producto->nombre }}
                                    </h6>

                                    <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
                                        <span class="ms-chip">{{ $producto->categoria->nombre ?? 'Sin categoría' }}</span>
                                        @if($producto->codigo)
                                            <span class="small text-muted">#{{ $producto->codigo }}</span>
                                        @endif
                                        @if(!$producto->control && comprasHabilitados())
                                            <span class="badge bg-warning text-dark" style="font-size: 0.64rem;">Sin control</span>
                                        @endif
                                    </div>

                                    @if($producto->tags->count() > 0)
                                        <div class="d-none d-sm-flex flex-wrap gap-1 mb-1">
                                            @foreach($producto->tags->take(3) as $tag)
                                                <span class="badge bg-info-subtle text-info border border-info-subtle" style="font-size: 0.64rem;">{{ $tag->nombre }}</span>
                                            @endforeach
                                            @if($producto->tags->count() > 3)
                                                <small class="text-muted">+{{ $producto->tags->count() - 3 }}</small>
                                            @endif
                                        </div>
                                    @endif
                                </div>

                                <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                                    @if(comprasHabilitados())
                                        <span class="ms-stock-chip {{ $stockClass }}">
                                            <i class="fa-solid fa-cubes"></i>
                                            <span>{{ $sinStock ? 'Sin stock' : $producto->stock_formateado }}</span>
                                        </span>
                                        @if($producto->vencidos > 0)
                                            <span class="text-danger small fw-bold" title="Stock vencido/pinchado">
                                                <i class="fa-solid fa-triangle-exclamation"></i> {{ $producto->vencidos }}
                                            </span>
                                        @endif
                                    @endif
                                    @if(!ventasSoloUnidad())
                                        <small class="text-muted">
                                            <i class="fa-solid fa-ruler me-1"></i>{{ $producto->medida_formateada }} ({{ $producto->cantidad }})
                                        </small>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Price Bento Strip --}}
                        <div class="ms-price-strip">
                            @if(comprasHabilitados())
                                <div class="ms-price-box">
                                    <div class="ms-price-label">Compra</div>
                                    <div class="ms-price-value text-muted">{{ number_format($producto->precio_de_compra, 2) }}</div>
                                </div>
                            @endif
                            @if(!ventasSoloUnidad())
                                <div class="ms-price-box">
                                    <div class="ms-price-label">Mayor</div>
                                    <div class="ms-price-value text-success">{{ number_format($producto->precio_por_mayor, 2) }}</div>
                                </div>
                            @endif
                            <div class="ms-price-box">
                                <div class="ms-price-label">Menor</div>
                                <div class="ms-price-value text-primary">{{ number_format($producto->precio_por_menor, 2) }}</div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="card text-center py-5">
                <div class="card-body">
                    <i class="fa-solid fa-box-open fa-3x mb-3 text-muted opacity-50"></i>
                    <p class="h6 text-muted mb-2">No se encontraron productos</p>
                    <button type="button" class="btn btn-sm btn-primary" wire:click="create">
                        <i class="fa-solid fa-plus me-1"></i>Crear producto
                    </button>
                </div>
            </div>
        @endif

        @include('partials.mobile-load-more', ['results' => $productos, 'label' => 'productos'])
    </div>

    @include('partials.paginate-bar', ['results' => $productos, 'storageKey' => 'productos'])

    <!-- Modal Ajuste de Stock -->
    @if ($mostrarModalStock)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);">
            <div class="modal-dialog modal-dialog-centered" style="max-width: 380px;">
                <div class="modal-content">
                    <div class="modal-header py-2">
                        <h6 class="modal-title fw-bold mb-0">
                            <i class="fa-solid fa-boxes-stacked me-2 text-success"></i>
                            {{ $stockProductoNombre }}
                        </h6>
                        <button type="button" class="btn-close" wire:click="cerrarModalStock"></button>
                    </div>
                    <div class="modal-body" x-data x-init="$nextTick(() => $el.querySelector('input[type=number]').focus())">
                        {{-- Inputs cantidad --}}
                        <div class="row g-2 mb-2">
                            @if($stockProductoCantidad > 1)
                            <div class="col-6">
                                <label class="form-label small text-center w-100 mb-1">
                                    Paquetes <span class="text-muted">(× {{ $stockProductoCantidad }})</span>
                                </label>
                                <input type="number" class="form-control form-control-lg text-center"
                                    wire:model="stockEnteros"
                                    min="0" step="1" placeholder="0">
                                @error('stockEnteros')
                                    <span class="text-danger small">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="col-6">
                            @else
                            <div class="col-12">
                            @endif
                                <label class="form-label small text-center w-100 mb-1">Unidades</label>
                                <input type="number" class="form-control form-control-lg text-center"
                                    wire:model="stockUnidades"
                                    min="0" step="1" placeholder="0">
                                @error('stockUnidades')
                                    <span class="text-danger small">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        {{-- Observación --}}
                        <input type="text" class="form-control form-control-sm" wire:model="stockObs"
                            placeholder="Observación (opcional)" maxlength="255">
                    </div>
                    <div class="modal-footer py-2 gap-2">
                        <button type="button"
                            class="btn btn-danger flex-fill"
                            wire:click="aplicarAjusteStock('reducir')"
                            wire:loading.attr="disabled"
                            wire:target="aplicarAjusteStock">
                            <span wire:loading.remove wire:target="aplicarAjusteStock">
                                <i class="fa-solid fa-minus"></i>
                            </span>
                            <span wire:loading wire:target="aplicarAjusteStock">
                                <span class="spinner-border spinner-border-sm"></span>
                            </span>
                        </button>
                        <button type="button"
                            class="btn btn-success flex-fill"
                            wire:click="aplicarAjusteStock('incrementar')"
                            wire:loading.attr="disabled"
                            wire:target="aplicarAjusteStock">
                            <span wire:loading.remove wire:target="aplicarAjusteStock">
                                <i class="fa-solid fa-plus"></i>
                            </span>
                            <span wire:loading wire:target="aplicarAjusteStock">
                                <span class="spinner-border spinner-border-sm"></span>
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal para Crear/Editar Producto -->
    @if ($mostrarModal)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);">
            <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
                <div class="modal-content" wire:ignore.self>
                    <div class="modal-header">
                        <h5 class="modal-title">{{ $editMode ? 'Editar Producto' : 'Nuevo Producto' }}</h5>
                        <button type="button" class="btn-close" wire:click="closeModal"></button>
                    </div>
                    <div class="modal-body">
                    <form wire:submit.prevent="save">
                        <div class="row">
                            <!-- Columna Izquierda: Imagen -->
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Imagen del Producto</label>
                                    <div style="border: 2px dashed #ccc; border-radius: 8px; padding: 15px; text-align: center; height: 320px; display: flex; flex-direction: column; align-items: center; justify-content: center; background-color: #f8f9fa;">
                                        @if ($imagen_preview_url)
                                            <img src="{{ $imagen_preview_url }}" alt="Preview"
                                                style="max-width: 100%; max-height: 230px; object-fit: contain; border-radius: 6px; margin-bottom: 10px;">
                                        @elseif ($editMode && $producto_actual && $producto_actual->imagen)
                                            <img src="{{ $producto_actual->photo_url }}" alt="Producto"
                                                style="max-width: 100%; max-height: 230px; object-fit: contain; border-radius: 6px; margin-bottom: 10px;"
                                                data-fallback="{{ asset('assets/images/product-placeholder.svg') }}">
                                        @else
                                            <div class="text-muted mb-3">
                                                <i class="fa-solid fa-image fa-3x mb-2 opacity-50"></i>
                                                <p class="mb-0 small">Sin imagen seleccionada</p>
                                            </div>
                                        @endif
                                        <button type="button"
                                                class="btn btn-outline-primary btn-sm mt-2"
                                                wire:click="abrirGaleria">
                                            <i class="fa-solid fa-images me-1"></i>
                                            @if ($imagen_preview_url || ($editMode && $producto_actual?->imagen))
                                                Cambiar imagen
                                            @else
                                                Seleccionar imagen
                                            @endif
                                        </button>
                                    </div>
                                </div>

                                <!-- Control de Stock debajo de la imagen -->
                                                @if(comprasHabilitados())
                                <div class="mb-3">
                                    <label class="form-label">Control de Stock</label>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" role="switch"
                                            id="control" wire:model="control">
                                        <label class="form-check-label" for="control">
                                            {{ $control ? 'Activado' : 'Desactivado' }}
                                        </label>
                                    </div>
                                    <small class="text-muted">Si está desactivado, no se restará del stock al vender</small>
                                </div>
                                                @endif
                            </div>

                            <!-- Columna Derecha: Formulario -->
                            <div class="col-md-8">
                                <div class="row">
                                    <!-- Nombre -->
                                    <div class="col-md-12 mb-3">
                                        <label for="nombre" class="form-label">Nombre <span
                                                class="text-danger">*</span></label>
                                        <input type="text"
                                            class="form-control @error('nombre') is-invalid @enderror"
                                            wire:model="nombre" id="nombre"
                                            placeholder="Ej: Cerveza Paceña 620ml">
                                        @error('nombre')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <!-- Categoría -->
                                    <div class="col-md-6 mb-3">
                                        <label for="categoria_id" class="form-label">Categoría <span
                                                class="text-danger">*</span></label>
                                        <div class="input-group">
                                            @if ($addingNewCategoria)
                                                <input type="text"
                                                    class="form-control @error('categoria_id') is-invalid @enderror"
                                                    wire:model="categoria_id" id="categoria_id"
                                                    placeholder="Ej: Bebidas">
                                                <button class="btn btn-outline-secondary" type="button"
                                                    wire:click="toggleCategoriaInput" title="Volver al selector">
                                                    <i class="fa-solid fa-arrow-left"></i>
                                                </button>
                                            @else
                                                <select class="form-select @error('categoria_id') is-invalid @enderror"
                                                    wire:model="categoria_id" id="categoria_id">
                                                    <option value="">Seleccione una categoría</option>
                                                    @foreach ($categorias as $categoria)
                                                        <option value="{{ $categoria->id }}">{{ $categoria->nombre }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <button class="btn btn-outline-secondary" type="button"
                                                    wire:click="toggleCategoriaInput" title="Agregar nueva categoría">
                                                    <i class="fa-solid fa-plus"></i>
                                                </button>
                                            @endif
                                        </div>
                                        @error('categoria_id')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <!-- Medida -->
                                    @if(!ventasSoloUnidad())
                                    <div class="col-md-6 mb-3">
                                        <label for="medida" class="form-label">Medida <span
                                                class="text-danger">*</span></label>
                                        <div class="input-group">
                                            @if ($addingNewMedida)
                                                <input type="text"
                                                    class="form-control @error('medida') is-invalid @enderror"
                                                    wire:model="medida" id="medida" placeholder="Ej: six pack">
                                                <button class="btn btn-outline-secondary" type="button"
                                                    wire:click="toggleMedidaInput" title="Volver al selector">
                                                    <i class="fa-solid fa-arrow-left"></i>
                                                </button>
                                            @else
                                                <select class="form-select @error('medida') is-invalid @enderror"
                                                    wire:model="medida" id="medida">
                                                    <option value="">Seleccione una medida</option>
                                                    @foreach ($medidas as $medida_item)
                                                        <option value="{{ $medida_item->nombre }}">
                                                            {{ ucfirst($medida_item->nombre) }}</option>
                                                    @endforeach
                                                </select>
                                                <button class="btn btn-outline-secondary" type="button"
                                                    wire:click="toggleMedidaInput" title="Agregar nueva medida">
                                                    <i class="fa-solid fa-plus"></i>
                                                </button>
                                            @endif
                                        </div>
                                        @error('medida')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    @endif

                                    <!-- Código + Cantidad + Stock Mínimo en la misma fila -->
                                    <div class="col-md-4 mb-3">
                                        <label for="codigo" class="form-label">Código</label>
                                        <input type="text"
                                            class="form-control @error('codigo') is-invalid @enderror"
                                            wire:model="codigo" id="codigo" placeholder="Ej: CRV001">
                                        @error('codigo')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    @if(!ventasSoloUnidad())
                                    <div class="col-md-4 mb-3">
                                        <label for="cantidad" class="form-label">Cantidad (unidades) <span
                                                class="text-danger">*</span></label>
                                        <input type="number"
                                            class="form-control @error('cantidad') is-invalid @enderror"
                                            wire:model="cantidad" wire:change="recalcularPrecioMenor" id="cantidad" placeholder="Ej: 12">
                                        @error('cantidad')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="col-md-4 mb-3">
                                        <label for="stock_minimo" class="form-label">Stock Mínimo</label>
                                        <input type="number"
                                            class="form-control @error('stock_minimo') is-invalid @enderror"
                                            wire:model="stock_minimo" id="stock_minimo" placeholder="0" min="0">
                                        @error('stock_minimo')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    @endif

                                    <!-- Precio de Compra -->
                                    @if(comprasHabilitados())
                                    <div class="col-md-4 mb-3">
                                        <label for="precio_de_compra" class="form-label">Precio Compra (Bs.) <span
                                                class="text-danger">*</span></label>
                                        <input type="number" step="0.01"
                                            class="form-control @error('precio_de_compra') is-invalid @enderror"
                                            wire:model="precio_de_compra" id="precio_de_compra" placeholder="0.00">
                                        @error('precio_de_compra')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    @endif

                                    <!-- Precio por Mayor -->
                                    @if(!ventasSoloUnidad())
                                    <div class="col-md-4 mb-3">
                                        <label for="precio_por_mayor" class="form-label">Precio Mayor (Bs.) <span
                                                class="text-danger">*</span></label>
                                        <input type="number" step="0.01"
                                            class="form-control @error('precio_por_mayor') is-invalid @enderror"
                                            wire:model="precio_por_mayor" wire:change="recalcularPrecioMenor" id="precio_por_mayor" placeholder="0.00"
                                            @keydown.tab.prevent="window._focusMenorProductos = true; $wire.recalcularPrecioMenor()">
                                        @error('precio_por_mayor')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    @endif

                                    <!-- Precio por Menor -->
                                    <div class="col-md-4 mb-3">
                                        <label for="precio_por_menor" class="form-label">Precio Menor (Bs.) <span
                                                class="text-danger">*</span></label>
                                        <input type="number" step="0.01"
                                            class="form-control @error('precio_por_menor') is-invalid @enderror"
                                            wire:model="precio_por_menor" id="precio_por_menor" placeholder="0.00">
                                        @error('precio_por_menor')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <!-- Tags / Nombres Alternativos -->
                                    <div class="col-md-12 mb-3" x-data="tagsInput()" wire:ignore>
                                        <label for="tags_input" class="form-label">
                                            <i class="fa-solid fa-tags me-1"></i>Tags / Nombres Alternativos
                                        </label>

                                        <!-- Área de tags como badges -->
                                        <div class="tags-container border rounded p-2 mb-2"
                                             style="min-height: 50px; cursor: text; background-color: #fff;"
                                             @click="$refs.tagInput.focus()">
                                            <template x-for="(tag, index) in tags" :key="index">
                                                <span class="badge bg-primary me-1 mb-1"
                                                      style="font-size: 0.875rem; padding: 0.4rem 0.6rem;">
                                                    <span x-text="tag"></span>
                                                    <button type="button" class="btn-close btn-close-white ms-2"
                                                            style="font-size: 0.6rem; padding: 0;"
                                                            @click.stop="removeTag(index)"
                                                            aria-label="Eliminar">
                                                    </button>
                                                </span>
                                            </template>
                                            <input type="text"
                                                   x-ref="tagInput"
                                                   x-model="currentTag"
                                                   @keydown.enter.prevent="addTag"
                                                   @keydown.comma.prevent="addTag"
                                                   class="border-0 outline-0"
                                                   style="outline: none; box-shadow: none; min-width: 200px;"
                                                   placeholder="Escribe y presiona coma o enter">
                                        </div>

                                        <!-- Input oculto para Livewire -->
                                        <input type="hidden" wire:model.defer="tags_input" x-ref="hiddenInput">

                                        @error('tags_input')
                                            <div class="text-danger small">{{ $message }}</div>
                                        @enderror
                                        <small class="text-muted">
                                            Presiona <kbd>,</kbd> o <kbd>Enter</kbd> para agregar cada tag
                                        </small>
                                    </div>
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

    <!-- Componente Galería Modal -->
    <livewire:galeria-modal wire:key="productos-galeria-modal" />

    <!-- Componente anidado de Kardex Modal -->
    <livewire:kardex-modal wire:key="productos-kardex-modal" />

    @script
    <script>
        (() => {
            // Foco inicial en el buscador solo al montar el componente
            if (!$wire.mostrarModal) {
                requestAnimationFrame(() => {
                    const s = document.getElementById('searchInput');
                    if (s) s.focus();
                });
            }

            // Aplicar foco en precio_por_menor DESPUÉS de que Livewire termine el DOM patch
            if (!window.__msProductosHooksBound) {
                window.__msProductosHooksBound = true;

                Livewire.hook('commit', ({ component, commit, respond, succeed, fail }) => {
                    succeed(({ snapshot, effects }) => {
                        if (window._focusMenorProductos) {
                            window._focusMenorProductos = false;
                            requestAnimationFrame(() => {
                                requestAnimationFrame(() => {
                                    const el = document.getElementById('precio_por_menor');
                                    if (el) { el.focus(); el.select(); }
                                });
                            });
                        }
                    });
                });

                Livewire.on('reset-tags', () => {
                    window.dispatchEvent(new CustomEvent('reset-tags-alpine'));
                });

                Livewire.on('load-tags', () => {
                    window.dispatchEvent(new CustomEvent('load-tags-alpine'));
                });

                Livewire.on('medida-created', () => {
                    Livewire.dispatch('$refresh');
                });
            }

            // Alpine.js component para tags profesionales
            window.tagsInput = function() {
                return {
                    tags: [],
                    currentTag: '',

                    init() {
                        this.loadTagsFromWire();

                        window.addEventListener('reset-tags-alpine', () => {
                            this.resetTags();
                        });

                        window.addEventListener('load-tags-alpine', () => {
                            this.loadTagsFromWire();
                        });

                        window.addEventListener('tags-loaded', (event) => {
                            if (event.detail && event.detail.tags) {
                                this.$wire.tags_input = event.detail.tags;
                                this.loadTagsFromWire();
                            }
                        });
                    },

                    loadTagsFromWire() {
                        const tagsInput = this.$wire.tags_input;
                        if (tagsInput && tagsInput.length > 0) {
                            this.tags = tagsInput.split(',').map(t => t.trim()).filter(t => t.length > 0);
                        } else {
                            this.tags = [];
                        }
                    },

                    resetTags() {
                        this.tags = [];
                        this.currentTag = '';
                        if (this.$refs.hiddenInput) {
                            this.$refs.hiddenInput.value = '';
                        }
                    },

                    addTag() {
                        const tag = this.currentTag.trim();
                        if (tag && !this.tags.includes(tag)) {
                            this.tags.push(tag);
                            this.currentTag = '';
                            this.updateHiddenInput();
                        }
                    },

                    removeTag(index) {
                        this.tags.splice(index, 1);
                        this.updateHiddenInput();
                    },

                    updateHiddenInput() {
                        const tagsString = this.tags.join(', ');
                        if (this.$refs.hiddenInput) {
                            this.$refs.hiddenInput.value = tagsString;
                        }
                        this.$wire.tags_input = tagsString;
                    }
                };
            };
        })();
    </script>
    @endscript
</div>
