<div x-data="{
    mostrarCarritoMovil: false,
    papelTamano: localStorage.getItem('papel_tamano') || '58mm',

    truncateMiddle(text, context = 'card') {
        if (!text) return '';
        const is58mm = this.papelTamano === '58mm';
        let limit;

        if (context === 'card') {
            limit = is58mm ? 26 : 34;
        } else if (context === 'search') {
            limit = is58mm ? 34 : 44;
        }

        if (text.length <= limit) return text;
        const start = Math.floor((limit - 3) / 2);
        const end = Math.ceil((limit - 3) / 2);
        return text.substring(0, start) + '...' + text.substring(text.length - end);
    }
}"
     @hide-mobile-cart.window="mostrarCarritoMovil = false">

    <div class="ms-pos-screen">
        <div class="row g-2">
            <!-- Columna de Items (Izquierda) - Oculta en móvil por defecto -->
            <div class="pos-items-col col-12 col-md-8 col-lg-9" :class="{ 'd-none': !mostrarCarritoMovil }">
                <div class="pos-items-scroll">
                    <div class="row g-2">
                        @forelse($items as $index => $item)
                            @php
                                $tieneControl = (bool) ($item['control'] ?? false);
                                $stockItem = (int) ($item['stock'] ?? 0);
                                $cpm = (int) ($item['stock_empaque'] ?? $item['cantidad_por_medida'] ?? 1);
                                if (!$tieneControl) {
                                    $stockFormateado = 'Sin control';
                                } elseif ($cpm > 1) {
                                    $entS = intdiv($stockItem, $cpm);
                                    $uniS = $stockItem % $cpm;
                                    $medS = strtolower(mb_substr($item['medida'] ?? 'u', 0, 1));
                                    $stockFormateado = ($entS > 0 ? $entS . $medS : '') . ($uniS > 0 ? ($entS > 0 ? ' - ' : '') . $uniS . 'u' : '');
                                    if ($stockFormateado === '') $stockFormateado = '0u';
                                } else {
                                    $stockFormateado = $stockItem . 'u';
                                }
                                $sinStockItem = $tieneControl && $stockItem <= 0;
                            @endphp
                            <div class="col-12 col-md-6 col-xl-4" wire:key="item-{{ $item['id'] }}">
                                <div class="card pos-cart-item-card mb-0 h-100">
                                    <div class="card-body p-2">
                                        <!-- Nombre y Botón Eliminar -->
                                        <div class="d-flex justify-content-between align-items-start mb-1">
                                            <div class="flex-grow-1 min-w-0">
                                                <h5 class="mb-0 fw-bold text-truncate" style="font-size: 0.9rem;"
                                                    :title="'{{ addslashes($item['nombre']) }}'"
                                                    x-text="truncateMiddle('{{ addslashes($item['nombre']) }}', 'card')"></h5>
                                            </div>
                                            <button type="button" class="btn btn-link p-0 text-danger ms-1"
                                                wire:click="confirmEliminarItem({{ $index }})"
                                                title="Eliminar"
                                                style="font-size: 1rem; line-height: 1;">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </div>

                                        <!-- Imagen + Stock y Inputs Encuadrados (estilo FADI) -->
                                        <div class="pos-cart-item-grid">
                                            <div class="pos-cart-item-media">
                                                <div class="pos-cart-item-img-box">
                                                    <img src="{{ $item['imagen'] }}" alt="{{ $item['nombre'] }}"
                                                        class="rounded"
                                                        data-fallback="{{ asset('assets/images/product-placeholder.svg') }}">
                                                </div>
                                                <div class="pos-cart-item-stock-box {{ $sinStockItem ? 'ms-stock-zero' : 'ms-stock-high' }}"
                                                     title="{{ $stockFormateado }}">
                                                    {{ $stockFormateado }}
                                                </div>
                                            </div>

                                            <div class="pos-cart-item-inputs">
                                                <div class="row g-1">
                                                    @if($item['cantidad_por_medida'] > 1)
                                                        <div class="col-6">
                                                            <label class="form-label mb-0 small fw-bold" style="font-size: 0.68rem; line-height: 1.1;">Enteros</label>
                                                            <input type="number"
                                                                class="form-control form-control-sm text-center"
                                                                wire:model.blur="items.{{ $index }}.enteros"
                                                                wire:change="actualizarItem({{ $index }})"
                                                                @keydown.enter.prevent="abrirModalSuma({{ $index }}, 'enteros', $event.target.value)"
                                                                onclick="this.select()"
                                                                inputmode="numeric"
                                                                step="1"
                                                                min="0"
                                                                placeholder="0">
                                                        </div>
                                                        <div class="col-6">
                                                            <label class="form-label mb-0 small fw-bold" style="font-size: 0.68rem; line-height: 1.1;">Unidades</label>
                                                            <input type="number"
                                                                class="form-control form-control-sm text-center"
                                                                wire:model.blur="items.{{ $index }}.unidades"
                                                                wire:change="actualizarItem({{ $index }})"
                                                                @keydown.enter.prevent="abrirModalSuma({{ $index }}, 'unidades', $event.target.value)"
                                                                onclick="this.select()"
                                                                inputmode="numeric"
                                                                step="1"
                                                                min="0"
                                                                max="{{ $item['cantidad_por_medida'] - 1 }}"
                                                                placeholder="0">
                                                        </div>
                                                    @else
                                                        <div class="col-12">
                                                            <label class="form-label mb-0 small fw-bold" style="font-size: 0.68rem; line-height: 1.1;">Cantidad</label>
                                                            <input type="number"
                                                                class="form-control form-control-sm text-center"
                                                                wire:model.blur="items.{{ $index }}.unidades"
                                                                wire:change="actualizarItem({{ $index }})"
                                                                @keydown.enter.prevent="abrirModalSuma({{ $index }}, 'unidades', $event.target.value)"
                                                                onclick="this.select()"
                                                                inputmode="numeric"
                                                                step="1"
                                                                min="0"
                                                                placeholder="0">
                                                        </div>
                                                    @endif

                                                    <div class="col-6">
                                                        <label class="form-label mb-0 small fw-bold" style="font-size: 0.68rem; line-height: 1.1;">Precio</label>
                                                        <input type="number"
                                                            class="form-control form-control-sm text-center"
                                                            wire:model.live="items.{{ $index }}.precio"
                                                            wire:change="actualizarItem({{ $index }})"
                                                            onclick="this.select()"
                                                            step="0.01"
                                                            min="0"
                                                            placeholder="0">
                                                    </div>
                                                    <div class="col-6">
                                                        <label class="form-label mb-0 small fw-bold" style="font-size: 0.68rem; line-height: 1.1;">Subtotal</label>
                                                        <input type="number"
                                                            class="form-control form-control-sm text-center fw-bold"
                                                            wire:model.live="items.{{ $index }}.subtotal"
                                                            wire:change="actualizarSubtotal({{ $index }})"
                                                            onclick="this.select()"
                                                            step="0.01"
                                                            min="0"
                                                            placeholder="0">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="col-12">
                                <div class="pos-cart-empty">
                                    <div class="pos-cart-empty-icon">
                                        <i class="fa-solid fa-boxes-stacked"></i>
                                    </div>
                                    <h5 class="fw-bold mb-1" style="color: var(--ms-text-main);">Préstamo de envases vacío</h5>
                                    <p class="mb-0 small" style="color: var(--ms-text-muted); max-width: 320px;">
                                        Usa el buscador superior o selecciona envases del panel derecho para agregarlos.
                                    </p>
                                </div>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Columna de Envases / Resultados (Derecha) - Usa el buscador global del header -->
            <div class="pos-catalog-col col-12 col-md-4 col-lg-3" :class="{ 'd-none': mostrarCarritoMovil }">
                <div class="pos-catalog-card">
                    <div class="d-flex justify-content-between align-items-center mb-2 pb-2" style="border-bottom: 1px solid var(--ms-divider);">
                        <span class="fw-bold" style="font-size: 0.85rem; color: var(--ms-text-main);">
                            <i class="fa-solid fa-boxes-stacked me-1 text-primary"></i> Envases / Resultados
                        </span>
                        @if(count($productosEncontrados ?? []) > 0)
                            <span class="badge" style="background: var(--ms-primary-gradient); color: #fff; font-size: 0.72rem;">{{ count($productosEncontrados) }}</span>
                        @endif
                    </div>

                    <!-- Nota informativa estilo FADI -->
                    <div class="py-1 px-2 mb-2 small d-flex align-items-center gap-2" style="background: var(--ms-info-bg); border: 1px solid var(--ms-info-border); color: var(--ms-info); border-radius: 8px; font-size: 0.74rem; flex-shrink: 0;">
                        <i class="fa-solid fa-lightbulb"></i>
                        <span><strong>Tip:</strong> Pon el precio en 0 para préstamos sin garantía</span>
                    </div>

                    <div class="pos-catalog-scroll">
                        @forelse($productosEncontrados ?? [] as $producto)
                            @php
                                $yaAgregado = collect($items)->firstWhere('producto_id', $producto['id']);
                                $sinStock = ($producto['control'] ?? false) && ($producto['stock'] ?? 0) <= 0;
                                $deshabilitado = (bool) $yaAgregado;
                            @endphp
                            <div class="pos-product-item {{ $deshabilitado ? 'disabled' : '' }}"
                                wire:key="producto-{{ $producto['id'] }}"
                                @if(!$deshabilitado)
                                    tabindex="0"
                                    wire:click="agregarProducto({{ $producto['id'] }})"
                                    @keydown.enter.prevent="$wire.agregarProducto({{ $producto['id'] }})"
                                @endif>
                                <img src="{{ $producto['imagen'] }}"
                                    alt="{{ $producto['nombre'] }}"
                                    class="pos-product-thumb"
                                    loading="lazy"
                                    data-fallback="{{ asset('assets/images/product-placeholder.svg') }}">
                                <div class="flex-grow-1 min-w-0">
                                    <div class="pos-product-name" :title="'{{ addslashes($producto['nombre']) }}'" x-text="truncateMiddle('{{ addslashes($producto['nombre']) }}', 'search')"></div>
                                    <div class="d-flex gap-1 align-items-center mt-1 flex-wrap">
                                        <span class="badge {{ $sinStock ? 'ms-stock-zero' : 'ms-stock-high' }}" style="font-size: 0.68rem;">
                                            {{ $producto['stock_formateado'] ?? ($producto['stock'] ?? 0) }}
                                        </span>
                                        <span class="badge" style="background: var(--ms-surface); color: var(--ms-text-subtle); border: 1px solid var(--ms-card-border); font-size: 0.68rem;">
                                            {{ $producto['medida'] }} ({{ $producto['cantidad'] ?? 1 }}u)
                                        </span>
                                    </div>
                                </div>
                                <div class="flex-shrink-0">
                                    @if($yaAgregado)
                                        <i class="fa-solid fa-circle-check text-success" style="font-size: 1.15rem;" title="Agregado"></i>
                                    @else
                                        <div class="pos-product-add-btn">
                                            <i class="fa-solid fa-plus" style="font-size: 0.78rem;"></i>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-4" style="color: var(--ms-text-muted);">
                                <i class="fa-solid fa-search fa-2x mb-2 opacity-50"></i>
                                <p class="mb-0 small fw-bold" style="color: var(--ms-text-main);">No se encontraron envases</p>
                                <small style="font-size: 0.76rem;">Intenta con otro término en el buscador superior</small>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Paso 1: Fecha de Préstamo -->
    @if($pasoActual === 1)
    <div class="modal fade show d-block" tabindex="-1" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.58); backdrop-filter: blur(4px); overflow-y: auto; z-index: 9999;">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 600px;">
            <div class="modal-content shadow-lg">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="fa-solid fa-calendar me-2"></i>
                        Paso 1: Fecha de Préstamo
                    </h5>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="fechaPrestamo" class="form-label fw-bold">Fecha del Préstamo</label>
                        <input type="date"
                            id="fechaPrestamo"
                            class="form-control form-control-lg text-center"
                            wire:model="fechaPrestamo"
                            max="{{ date('Y-m-d') }}">
                        <small class="text-muted">
                            <i class="fa-solid fa-info-circle me-1"></i>
                            Presiona Enter para continuar
                        </small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" wire:click="cancelarPagoEnProceso">
                        <i class="fa-solid fa-times me-1"></i>
                        Cancelar <span class="badge bg-white text-secondary ms-1">Esc</span>
                    </button>
                    <button type="button" class="btn btn-primary" wire:click="avanzarPaso1">
                        <i class="fa-solid fa-arrow-right me-1"></i>
                        Siguiente <span class="badge bg-white text-primary ms-1">Enter</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Modal Paso 2: Selección de Cliente -->
    @if($pasoActual === 2)
    <div class="modal fade show d-block" tabindex="-1" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.58); backdrop-filter: blur(4px); overflow-y: auto; z-index: 9999;">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 600px;">
            <div class="modal-content shadow-lg">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="fa-solid fa-user me-2"></i>
                        Paso 2: Seleccionar Cliente
                    </h5>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="buscarCliente" class="form-label fw-bold">Buscar cliente</label>
                        <input type="text"
                            id="buscarCliente"
                            class="form-control form-control-lg text-center"
                            wire:model.live.debounce.300ms="buscarCliente"
                            placeholder="Celular (8 dígitos) o nombre..."
                            x-init="$nextTick(() => $el.focus())">
                        <small class="text-muted">
                            <i class="fa-solid fa-info-circle me-1"></i>
                            Ingresa 8 dígitos para buscar por celular o el nombre del cliente
                        </small>
                    </div>

                    <!-- Resultados de búsqueda -->
                    @if(count($clientesEncontrados) > 0)
                        <div class="list-group mb-3" style="max-height: 300px; overflow-y: auto;">
                            @foreach($clientesEncontrados as $cliente)
                                <button type="button"
                                    class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"
                                    wire:click="seleccionarCliente({{ $cliente['id'] }})">
                                    <div>
                                        <h6 class="mb-0">{{ $cliente['nombre'] }}</h6>
                                        <small class="text-muted">
                                            <i class="fa-solid fa-phone me-1"></i>
                                            {{ $cliente['celular'] }}
                                        </small>
                                    </div>
                                    <i class="fa-solid fa-chevron-right"></i>
                                </button>
                            @endforeach
                        </div>
                    @endif

                    <!-- Formulario para nuevo cliente -->
                    @if($mostrarFormNuevoCliente)
                        <div class="alert alert-info">
                            <i class="fa-solid fa-user-plus me-1"></i>
                            <strong>Crear nuevo cliente</strong>
                            <p class="mb-0 small">Ingresa el nombre y presiona Enter para continuar</p>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                Nombre del Cliente
                                <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                id="nuevoClienteNombre"
                                class="form-control form-control-lg text-center"
                                wire:model="nuevoCliente.nombre"
                                placeholder="Ingresa el nombre y presiona Enter..."
                                x-init="$nextTick(() => $el.focus())"
                                @keydown.enter="if($el.value.trim() !== '') { $wire.call('crearYSeleccionarCliente') }">
                            @error('nuevoCliente.nombre') <span class="text-danger small">{{ $message }}</span> @enderror
                            <small class="text-muted">
                                <i class="fa-solid fa-keyboard me-1"></i>
                                Presiona Enter para crear y continuar
                            </small>
                        </div>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" wire:click="cancelarPagoEnProceso">
                        <i class="fa-solid fa-times me-1"></i>
                        Cancelar <span class="badge bg-white text-secondary ms-1">Esc</span>
                    </button>
                    <button type="button"
                        class="btn btn-primary"
                        wire:click="avanzarPaso2SinCliente"
                        :disabled="!$wire.clienteSeleccionado">
                        <i class="fa-solid fa-forward me-1"></i>
                        Continuar al Pago
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Modal Paso 3: Procesar Depósito -->
    @if($pasoActual === 3 && !$procesandoPago)
    <div class="modal fade show d-block" tabindex="-1" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.58); backdrop-filter: blur(4px); overflow-y: auto; z-index: 9999;">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 600px;">
            <div class="modal-content shadow-lg">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">
                        <i class="fa-solid fa-money-bill me-2"></i>
                        Paso 3: Procesar Depósito
                    </h5>
                </div>
                <div class="modal-body">
                    @php
                        $total = collect($items)->sum('subtotal');
                        $totalPagado = $montoPagoEfectivo + $montoPagoOnline;
                        $faltante = max(0, $total - $totalPagado);
                    @endphp

                    <!-- Inputs en línea: Total, Efectivo, Online -->
                    <div class="row g-3 mb-4">
                        <!-- Primera fila: Total y Efectivo -->
                        <div class="col-4">
                            <label class="form-label fw-bold">
                                <i class="fa-solid fa-shopping-cart text-primary me-1"></i>
                                Total
                            </label>
                            <input type="text"
                                class="form-control form-control-lg text-center fw-bold"
                                value="Bs. {{ number_format($total, 2) }}"
                                disabled
                                readonly
                                style="background-color: #e3f2fd; border-color: #2196f3;">
                        </div>
                        <div class="col-4">
                            <label for="montoPagoEfectivo" class="form-label fw-bold">
                                <i class="fa-solid fa-money-bill text-success me-1"></i>
                                Efectivo
                            </label>
                            <input type="number"
                                id="montoPagoEfectivo"
                                class="form-control form-control-lg text-center"
                                wire:model.live="montoPagoEfectivo"
                                min="0"
                                step="0.01"
                                placeholder="0.00"
                                x-init="$nextTick(() => { $el.focus(); $el.select(); })">
                        </div>
                        <div class="col-4">
                            <label for="montoPagoOnline" class="form-label fw-bold">
                                <i class="fa-solid fa-qrcode text-info me-1"></i>
                                Online
                            </label>
                            <input type="number"
                                id="montoPagoOnline"
                                class="form-control form-control-lg text-center"
                                wire:model.live="montoPagoOnline"
                                wire:keydown.enter="procesarDeposito"
                                min="0"
                                step="0.01"
                                placeholder="0.00">
                        </div>
                    </div>

                    <!-- Resumen en línea -->
                    <div class="d-flex justify-content-around align-items-center p-3 bg-light rounded mb-3">
                        <div class="text-center">
                            <small class="text-muted d-block">Efectivo</small>
                            <strong class="text-success fs-5">Bs. {{ number_format($montoPagoEfectivo, 2) }}</strong>
                        </div>
                        <div class="text-center">
                            <small class="text-muted d-block">Online</small>
                            <strong class="text-info fs-5">Bs. {{ number_format($montoPagoOnline, 2) }}</strong>
                        </div>
                        <div class="text-center">
                            <small class="text-muted d-block">Total Pagado</small>
                            <strong class="fs-5 {{ $totalPagado >= $total ? 'text-success' : 'text-danger' }}">
                                Bs. {{ number_format($totalPagado, 2) }}
                            </strong>
                        </div>
                    </div>

                    <!-- Detalle del cliente -->
                    @if($clienteNombre)
                        <div class="alert alert-light border mb-3 py-2">
                            <div class="d-flex align-items-center gap-2">
                                <i class="fa-solid fa-user-circle fa-2x text-primary"></i>
                                <div>
                                    <div class="fw-bold fs-5 text-dark">{{ $clienteNombre }}</div>
                                    @if($clienteCelular)
                                        <small class="text-muted"><i class="fa-solid fa-phone me-1"></i>{{ $clienteCelular }}</small>
                                    @endif
                                    @if($clienteDireccion)
                                        <small class="text-muted ms-2"><i class="fa-solid fa-map-marker-alt me-1"></i>{{ $clienteDireccion }}</small>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Alertas según el estado del pago -->
                    @if($faltante > 0)
                        <div class="alert alert-danger mb-0">
                            <i class="fa-solid fa-exclamation-triangle me-1"></i>
                            <strong>Falta por pagar: Bs. {{ number_format($faltante, 2) }}</strong>
                        </div>
                    @elseif($totalPagado > $total)
                        <div class="alert alert-warning mb-0">
                            <i class="fa-solid fa-info-circle me-1"></i>
                            Cambio: <strong>Bs. {{ number_format($totalPagado - $total, 2) }}</strong>
                        </div>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" wire:click="cancelarPagoEnProceso">
                        <i class="fa-solid fa-times me-1"></i>
                        Cancelar <span class="badge bg-white text-secondary ms-1">Esc</span>
                    </button>
                    <button type="button" class="btn btn-success" wire:click="procesarDeposito"
                        wire:loading.attr="disabled" wire:target="procesarDeposito">
                        <i class="fa-solid fa-check me-1" wire:loading.remove wire:target="procesarDeposito"></i>
                        <span class="spinner-border spinner-border-sm me-1" wire:loading wire:target="procesarDeposito"></span>
                        Finalizar <span class="badge bg-white text-success ms-1">Enter</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Modal: Procesando Depósito -->
    @if($procesandoPago)
    <div class="modal fade show d-block" tabindex="-1" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.58); backdrop-filter: blur(4px); overflow-y: auto; z-index: 9999;">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 600px;">
            <div class="modal-content shadow-lg border-0">
                <div class="modal-body py-5">
                    <div class="text-center">
                        <div class="spinner-border text-primary mb-4" role="status" style="width: 4rem; height: 4rem;">
                            <span class="visually-hidden">Procesando...</span>
                        </div>
                        <h4 class="text-primary mb-3">
                            <i class="fa-solid fa-clock me-2"></i>
                            Procesando Depósito...
                        </h4>
                        <p class="text-muted mb-0">
                            Por favor espere mientras se completa la transacción
                        </p>
                        <div class="progress mt-4" style="height: 8px;">
                            <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary"
                                 role="progressbar"
                                 style="width: 100%"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Espaciador para footer fijo en desktop -->
    <div class="pos-desktop-spacer" style="height: 68px;"></div>

    <!-- Footer fijo de checkout estilo FADI (Escritorio) -->
    <footer class="pos-checkout-bar">
        <div class="container-fluid p-0">
            <div class="d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-3">
                    <div class="text-center px-3" style="border-right: 1px solid var(--ms-divider);">
                        <small style="color: var(--ms-text-subtle); font-size: 0.7rem; text-transform: uppercase; font-weight: 700; display: block;">Préstamo</small>
                        <strong style="color: var(--ms-primary); font-size: 1.2rem; font-weight: 800;">#{{ $prestamo->numero_folio }}</strong>
                    </div>
                    <div class="text-center px-3">
                        <small style="color: var(--ms-text-subtle); font-size: 0.7rem; text-transform: uppercase; font-weight: 700; display: block;">Productos</small>
                        <strong style="color: var(--ms-text-main); font-size: 1.2rem; font-weight: 800;">{{ count($items) }}</strong>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2">
                    @if(count($items) > 0)
                        <button type="button" wire:click="iniciarCompletarVenta" class="pos-pay-button" title="Completar préstamo (Ctrl+Enter)">
                            <i class="fa-solid fa-handshake"></i>
                            <span>Bs. {{ number_format($this->total(), 2) }}</span>
                        </button>
                    @else
                        <button type="button" disabled class="pos-pay-button">
                            <i class="fa-solid fa-handshake"></i>
                            <span>Bs. 0.00</span>
                        </button>
                    @endif

                    <button type="button"
                        wire:click="cancelarVenta"
                        class="pos-action-btn btn-cancel"
                        title="Cancelar préstamo">
                        <i class="fa-solid fa-ban"></i>
                    </button>
                </div>
            </div>
        </div>
    </footer>

    <!-- Barra inferior fija para móvil estilo FADI: [Cancelar] [Carrito] [Pagar] -->
    <div class="pos-mobile-action-bar">
        <button type="button"
            wire:click="cancelarVenta"
            class="pos-mobile-action-btn btn-cancel"
            title="Cancelar Préstamo">
            <i class="fa-solid fa-ban" style="font-size: 1.15rem;"></i>
        </button>

        <button type="button"
            @click="mostrarCarritoMovil = !mostrarCarritoMovil"
            class="pos-mobile-action-btn btn-cart"
            :class="{ 'active': mostrarCarritoMovil }"
            :title="mostrarCarritoMovil ? 'Ver Envases' : 'Ver Préstamo'">
            <i class="fa-solid" :class="mostrarCarritoMovil ? 'fa-boxes-stacked' : 'fa-cart-shopping'" style="font-size: 1.15rem;"></i>
            @if(count($items) > 0)
                <span class="cart-badge">{{ count($items) }}</span>
            @endif
        </button>

        @if(count($items) > 0)
            <button type="button" wire:click="iniciarCompletarVenta" class="pos-mobile-pay-btn" title="Completar Préstamo">
                <i class="fa-solid fa-handshake"></i>
                <span>Bs. {{ number_format($this->total(), 2) }}</span>
            </button>
        @else
            <button type="button" disabled class="pos-mobile-pay-btn">
                <i class="fa-solid fa-handshake"></i>
                <span>Bs. 0.00</span>
            </button>
        @endif
    </div>

    @script
        <script>
            // Devolver foco al buscador global del header después de agregar producto (solo escritorio)
            $wire.on('focusBuscador', () => {
                setTimeout(() => {
                    if (window.innerWidth < 992 || document.documentElement.classList.contains('ms-forced-portrait')) return;
                    if (document.querySelector('.modal.show, .swal2-container')) return;
                    const buscador = document.getElementById('buscar');
                    if (buscador) {
                        buscador.focus();
                        buscador.select();
                    }
                }, 80);
            });

            // Modal para sumar cantidad con SweetAlert
            window.abrirModalSuma = function(index, campo, valorActual) {
                Swal.fire({
                    title: 'Agregar cantidad',
                    input: 'number',
                    inputValue: '',
                    inputAttributes: {
                        min: 0,
                        step: 1,
                        autocomplete: 'off'
                    },
                    showCancelButton: true,
                    confirmButtonText: 'Sumar',
                    cancelButtonText: 'Cancelar',
                    didOpen: () => {
                        const input = Swal.getInput();
                        input.focus();
                        input.select();
                    },
                    preConfirm: (cantidad) => {
                        if (!cantidad || cantidad < 0) {
                            Swal.showValidationMessage('Ingrese una cantidad válida');
                            return false;
                        }
                        return cantidad;
                    }
                }).then((result) => {
                    if (result.isConfirmed && result.value) {
                        const cantidadASumar = parseInt(result.value);
                        const valorActualNum = parseInt(valorActual) || 0;
                        const nuevoValor = valorActualNum + cantidadASumar;

                        // Actualizar el valor en Livewire
                        $wire.set('items.' + index + '.' + campo, nuevoValor);
                        $wire.call('actualizarItem', index);
                    }
                });
            }

            // Manejar atajos de teclado en modales
            document.addEventListener('keydown', function(e) {
                // ESC para cancelar la secuencia completa
                if (e.key === 'Escape' && $wire.pasoActual > 0) {
                    e.preventDefault();
                    $wire.call('cancelarPagoEnProceso');
                    return;
                }

                // Paso 1: Fecha
                if ($wire.pasoActual === 1) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        $wire.call('avanzarPaso1');
                    }
                }

                // Paso 2: Cliente (Enter para avanzar sin cliente si no hay búsqueda activa)
                if ($wire.pasoActual === 2) {
                    const buscarInput = document.getElementById('buscarCliente');
                    if (e.key === 'Enter' && buscarInput && buscarInput.value === '') {
                        e.preventDefault();
                        $wire.call('avanzarPaso2SinCliente');
                    }
                }

                // Paso 3: Procesar Depósito (Enter para procesar)
                if ($wire.pasoActual === 3 && !$wire.procesandoPago) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        $wire.call('procesarDeposito');
                    }
                }

                // Atajo global Ctrl+Enter para iniciar la secuencia de Depósito
                if (e.key === 'Enter' && e.ctrlKey && $wire.pasoActual === 0) {
                    e.preventDefault();
                    $wire.call('iniciarCompletarVenta');
                }
            });

            // Observador de Cambios para mantener el foco en los inputs correctos
            Livewire.hook('morph.updated', ({ el, component }) => {
                setTimeout(() => {
                    // Enfocar input de monto efectivo cuando aparece
                    const montoPagoEfectivoInput = document.getElementById('montoPagoEfectivo');
                    if (montoPagoEfectivoInput && document.activeElement !== montoPagoEfectivoInput && document.activeElement.id !== 'montoPagoOnline') {
                        montoPagoEfectivoInput.focus();
                        montoPagoEfectivoInput.select();
                    }

                    // Enfocar campo nombre cuando aparece formulario nuevo cliente
                    const nuevoClienteNombre = document.getElementById('nuevoClienteNombre');
                    if (nuevoClienteNombre && document.activeElement !== nuevoClienteNombre) {
                        nuevoClienteNombre.focus();
                    }
                }, 50);
            });

            // Al finalizar préstamo: redirigir (la impresión ya fue despachada desde PHP)
            $wire.on('abrir-ticket-prestamo-y-redirigir', () => {
                setTimeout(() => {
                    window.location.href = '{{ route("prestamos") }}';
                }, 500);
            });
        </script>
    @endscript
</div>

