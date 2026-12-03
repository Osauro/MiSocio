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
                                $stockItem = (int) ($item['stock'] ?? 0);
                                $cpm = (int) ($item['cantidad_por_medida'] ?? 1);
                                if ($cpm > 1) {
                                    $entS = intdiv($stockItem, $cpm);
                                    $uniS = $stockItem % $cpm;
                                    $medS = strtolower(mb_substr($item['medida'] ?? 'u', 0, 1));
                                    $stockFormateado = ($entS > 0 ? $entS . $medS : '') . ($uniS > 0 ? ($entS > 0 ? ' - ' : '') . $uniS . 'u' : '');
                                    if ($stockFormateado === '') $stockFormateado = '0u';
                                } else {
                                    $stockFormateado = $stockItem . 'u';
                                }
                                $sinStockItem = $stockItem <= 0;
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
                                        <i class="fa-solid fa-basket-shopping"></i>
                                    </div>
                                    <h5 class="fw-bold mb-1" style="color: var(--ms-text-main);">Carrito de compra vacío</h5>
                                    <p class="mb-0 small" style="color: var(--ms-text-muted); max-width: 320px;">
                                        Usa el buscador superior o escanea códigos de barras para comenzar a cargar la compra.
                                    </p>
                                </div>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Columna de Resultados / Catálogo (Derecha) - Usa el buscador global del header -->
            <div class="pos-catalog-col col-12 col-md-4 col-lg-3" :class="{ 'd-none': mostrarCarritoMovil }">
                <div class="pos-catalog-card">
                    <div class="d-flex justify-content-between align-items-center mb-2 pb-2" style="border-bottom: 1px solid var(--ms-divider);">
                        <span class="fw-bold" style="font-size: 0.85rem; color: var(--ms-text-main);">
                            <i class="fa-solid fa-boxes-stacked me-1 text-primary"></i> Catálogo / Resultados
                        </span>
                        @if(strlen($buscar) >= 2)
                            <span class="badge" style="background: var(--ms-primary-gradient); color: #fff; font-size: 0.72rem;">{{ count($productosEncontrados) }}</span>
                        @endif
                    </div>

                    <div class="pos-catalog-scroll">
                        @if(strlen($buscar) >= 2)
                            @forelse($productosEncontrados as $producto)
                                @php
                                    $yaAgregado = collect($items)->firstWhere('producto_id', $producto['id']);
                                    $sinStock = ($producto['stock'] ?? 0) <= 0;
                                @endphp
                                <div class="pos-product-item {{ $yaAgregado ? 'disabled' : '' }}"
                                    wire:key="producto-{{ $producto['id'] }}"
                                    @if(!$yaAgregado)
                                        tabindex="0"
                                        wire:click="agregarProducto({{ $producto['id'] }})"
                                        @keydown.enter.prevent="$wire.agregarProducto({{ $producto['id'] }})"
                                    @endif>
                                    <img src="{{ $producto['photo_url'] }}"
                                        alt="{{ $producto['nombre'] }}"
                                        class="pos-product-thumb"
                                        loading="lazy"
                                        data-fallback="{{ asset('assets/images/product-placeholder.svg') }}">
                                    <div class="flex-grow-1 min-w-0">
                                        <div class="pos-product-name" :title="'{{ addslashes($producto['nombre']) }}'" x-text="truncateMiddle('{{ addslashes($producto['nombre']) }}', 'search')"></div>
                                        <div class="d-flex gap-1 align-items-center mt-1 flex-wrap">
                                            <span class="badge {{ $sinStock ? 'ms-stock-zero' : 'ms-stock-high' }}" style="font-size: 0.68rem;">
                                                {{ $producto['stock_formateado'] ?? $producto['stock'] }}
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
                                    <p class="mb-0 small fw-bold" style="color: var(--ms-text-main);">No se encontraron productos</p>
                                    <small style="font-size: 0.76rem;">Intenta con otro término en el buscador superior</small>
                                </div>
                            @endforelse
                        @else
                            <div class="text-center py-5" style="color: var(--ms-text-muted);">
                                <div style="width: 54px; height: 54px; border-radius: 50%; background: var(--ms-primary-soft); color: var(--ms-primary); display: flex; align-items: center; justify-content: center; margin: 0 auto 12px;">
                                    <i class="fa-solid fa-barcode fa-xl"></i>
                                </div>
                                <p class="mb-1 fw-bold" style="color: var(--ms-text-main); font-size: 0.92rem;">Búsqueda Rápida</p>
                                <small style="font-size: 0.78rem; display: block; max-width: 220px; margin: 0 auto;">
                                    Escribe al menos 2 caracteres en el buscador superior o escanea un código.
                                </small>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Paso 1: Fecha de Compra -->
    @if($pasoActual === 1)
    <div class="modal fade show d-block" tabindex="-1" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.58); backdrop-filter: blur(4px); overflow-y: auto; z-index: 9999;">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 600px;">
            <div class="modal-content shadow-lg">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="fa-solid fa-calendar me-2"></i>
                        Paso 1: Fecha de Compra
                    </h5>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="fechaCompra" class="form-label fw-bold">Fecha de la compra</label>
                        <input type="date"
                            id="fechaCompra"
                            class="form-control form-control-lg text-center"
                            wire:model="fechaCompra"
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
                        Cancelar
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

    <!-- Modal Paso 2: Selección de Proveedor -->
    @if($pasoActual === 2)
    <div class="modal fade show d-block" tabindex="-1" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.58); backdrop-filter: blur(4px); overflow-y: auto; z-index: 9999;">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 600px;">
            <div class="modal-content shadow-lg">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="fa-solid fa-user-tie me-2"></i>
                        Paso 2: Seleccionar Proveedor
                    </h5>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="buscarProveedor" class="form-label fw-bold">Buscar proveedor</label>
                        <input type="text"
                            id="buscarProveedor"
                            class="form-control form-control-lg text-center"
                            wire:model.live.debounce.300ms="buscarProveedor"
                            placeholder="Celular (8 dígitos) o nombre..."
                            x-init="$nextTick(() => $el.focus())">
                        <small class="text-muted">
                            <i class="fa-solid fa-info-circle me-1"></i>
                            Ingresa 8 dígitos para buscar por celular o el nombre del proveedor
                        </small>
                    </div>

                    <!-- Resultados de búsqueda -->
                    @if(count($proveedoresEncontrados) > 0)
                        <div class="list-group mb-3" style="max-height: 300px; overflow-y: auto;">
                            @foreach($proveedoresEncontrados as $proveedor)
                                <button type="button"
                                    class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"
                                    wire:click="seleccionarProveedor({{ $proveedor['id'] }})">
                                    <div>
                                        <h6 class="mb-0">{{ $proveedor['nombre'] }}</h6>
                                        <small class="text-muted">
                                            <i class="fa-solid fa-phone me-1"></i>
                                            {{ $proveedor['celular'] }}
                                        </small>
                                    </div>
                                    <i class="fa-solid fa-chevron-right"></i>
                                </button>
                            @endforeach
                        </div>
                    @endif

                    <!-- Formulario para nuevo proveedor -->
                    @if($mostrarFormNuevoProveedor)
                        <div class="row g-3 mt-2">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Nombre</label>
                                <input type="text"
                                    id="nuevoProveedorNombre"
                                    class="form-control text-center"
                                    wire:model="nuevoProveedor.nombre"
                                    x-init="$nextTick(() => $el.focus())"
                                    @keydown.enter="if($el.value.trim() !== '') { $wire.call('crearYSeleccionarProveedor') } else { $wire.call('avanzarPaso2SinProveedor') }">
                                @error('nuevoProveedor.nombre') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Celular</label>
                                <input type="text"
                                    class="form-control text-center"
                                    wire:model="nuevoProveedor.celular"
                                    @keydown.enter="if($wire.nuevoProveedor.nombre && $wire.nuevoProveedor.nombre.trim() !== '') { $wire.call('crearYSeleccionarProveedor') } else { $wire.call('avanzarPaso2SinProveedor') }">
                                @error('nuevoProveedor.celular') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Dirección</label>
                                <input type="text"
                                    class="form-control text-center"
                                    wire:model="nuevoProveedor.direccion"
                                    @keydown.enter="if($wire.nuevoProveedor.nombre && $wire.nuevoProveedor.nombre.trim() !== '') { $wire.call('crearYSeleccionarProveedor') } else { $wire.call('avanzarPaso2SinProveedor') }">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">NIT</label>
                                <input type="text"
                                    class="form-control text-center"
                                    wire:model="nuevoProveedor.nit"
                                    @keydown.enter="if($wire.nuevoProveedor.nombre && $wire.nuevoProveedor.nombre.trim() !== '') { $wire.call('crearYSeleccionarProveedor') } else { $wire.call('avanzarPaso2SinProveedor') }">
                            </div>
                        </div>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" wire:click="cancelarPagoEnProceso">
                        <i class="fa-solid fa-times me-1"></i>
                        Cancelar
                    </button>
                    <button type="button" class="btn btn-warning" wire:click="avanzarPaso2SinProveedor">
                        <i class="fa-solid fa-forward me-1"></i>
                        Continuar sin Proveedor
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Modal Paso 3: Añadir Saldo a Caja -->
    @if($pasoActual === 3)
    <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.58); backdrop-filter: blur(4px); overflow-y: auto;">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 600px;">
            <div class="modal-content shadow-lg">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="fa-solid fa-wallet me-2"></i>
                        Paso 3: Añadir Saldo a Caja
                    </h5>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        @php
                            $totalCompra = collect($items)->sum('subtotal');
                            $faltante = max(0, $totalCompra - $saldoCaja);
                        @endphp

                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <div class="alert alert-info mb-0">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span><i class="fa-solid fa-wallet me-1"></i> Saldo en caja:</span>
                                        <strong>Bs. {{ number_format($saldoCaja, 2) }}</strong>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="alert alert-warning mb-0">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span><i class="fa-solid fa-shopping-cart me-1"></i> Total compra:</span>
                                        <strong>Bs. {{ number_format($totalCompra, 2) }}</strong>
                                    </div>
                                </div>
                            </div>
                        </div>

                        @if($faltante > 0)
                            <div class="alert alert-danger mb-3">
                                <i class="fa-solid fa-exclamation-triangle me-1"></i>
                                Faltante: <strong>Bs. {{ number_format($faltante, 2) }}</strong>
                            </div>
                        @endif

                        <label for="montoAnadirCaja" class="form-label fw-bold">Monto a añadir (opcional)</label>
                        <input type="number"
                            id="montoAnadirCaja"
                            class="form-control form-control-lg text-center"
                            wire:model.live="montoAñadirCaja"
                            min="0"
                            step="0.01"
                            placeholder="0.00"
                            wire:keydown.enter="avanzarPaso3"
                            x-init="$nextTick(() => { $el.focus(); $el.select(); })">
                        <small class="text-muted">
                            <i class="fa-solid fa-info-circle me-1"></i>
                            Por defecto 0. Presione Enter para continuar
                        </small>
                    </div>
                    @if($montoAñadirCaja > 0)
                        <div class="alert alert-success">
                            <i class="fa-solid fa-check-circle me-1"></i>
                            Se añadirá Bs. {{ number_format($montoAñadirCaja, 2) }} a caja
                        </div>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" wire:click="retrocederPaso">
                        <i class="fa-solid fa-arrow-left me-1"></i>
                        Atrás
                    </button>
                    <button type="button" class="btn btn-primary" wire:click="avanzarPaso3">
                        <i class="fa-solid fa-arrow-right me-1"></i>
                        Continuar <span class="badge bg-white text-primary ms-1">Enter</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Modal Paso 4: Procesar Pago -->
    @if($pasoActual === 4 && !$procesandoPago)
    <div class="modal fade show d-block" tabindex="-1" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.58); backdrop-filter: blur(4px); overflow-y: auto; z-index: 9999;">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 600px;">
            <div class="modal-content shadow-lg">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">
                        <i class="fa-solid fa-money-bill me-2"></i>
                        Paso 4: Procesar Pago
                    </h5>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <h5 class="text-center mb-3">
                            Total: <span class="text-primary">Bs. {{ number_format(collect($items)->sum('subtotal'), 2) }}</span>
                        </h5>
                        <div class="alert alert-info mb-3">
                            <i class="fa-solid fa-info-circle me-1"></i>
                            Saldo en caja: <strong>Bs. {{ number_format($saldoCaja, 2) }}</strong>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="montoPago" class="form-label fw-bold">Monto a pagar en efectivo</label>
                        <input type="number"
                            id="montoPago"
                            class="form-control form-control-lg text-center"
                            wire:model.live="montoPago"
                            min="0"
                            max="{{ collect($items)->sum('subtotal') }}"
                            step="0.01"
                            wire:keydown.enter="procesarPago"
                            x-init="$nextTick(() => { $el.focus(); $el.select(); })">

                        @php
                            $total = collect($items)->sum('subtotal');
                            $credito = $total - $montoPago;
                        @endphp

                        @if($montoPago < $total && $proveedorSeleccionado !== null)
                            <div class="alert alert-warning mt-2 mb-0">
                                <i class="fa-solid fa-exclamation-triangle me-1"></i>
                                Efectivo: Bs. {{ number_format($montoPago, 2) }} |
                                Crédito: Bs. {{ number_format($credito, 2) }}
                            </div>
                        @elseif($montoPago == $total)
                            <div class="alert alert-success mt-2 mb-0">
                                <i class="fa-solid fa-check-circle me-1"></i>
                                Pago completo en efectivo
                            </div>
                        @endif

                        <small class="text-muted d-block mt-2">
                            <i class="fa-solid fa-info-circle me-1"></i>
                            Presione Enter para procesar el pago
                        </small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" wire:click="retrocederPaso">
                        <i class="fa-solid fa-arrow-left me-1"></i>
                        Atrás
                    </button>
                    <button type="button" class="btn btn-success" wire:click="procesarPago"
                        wire:loading.attr="disabled" wire:target="procesarPago">
                        <i class="fa-solid fa-check me-1" wire:loading.remove wire:target="procesarPago"></i>
                        <span class="spinner-border spinner-border-sm me-1" wire:loading wire:target="procesarPago"></span>
                        Procesar Pago <span class="badge bg-white text-success ms-1">Enter</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Modal: Procesando Pago -->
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
                            Procesando pago...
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
                        <small style="color: var(--ms-text-subtle); font-size: 0.7rem; text-transform: uppercase; font-weight: 700; display: block;">Compra</small>
                        <strong style="color: var(--ms-primary); font-size: 1.2rem; font-weight: 800;">#{{ $compra->numero_folio }}</strong>
                    </div>
                    <div class="text-center px-3">
                        <small style="color: var(--ms-text-subtle); font-size: 0.7rem; text-transform: uppercase; font-weight: 700; display: block;">Productos</small>
                        <strong style="color: var(--ms-text-main); font-size: 1.2rem; font-weight: 800;">{{ count($items) }}</strong>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2">
                    @if(count($items) > 0)
                        <button type="button" wire:click="iniciarCompletarCompra" class="pos-pay-button" title="Completar compra (Ctrl+Enter)">
                            <i class="fa-solid fa-cash-register"></i>
                            <span>Bs. {{ number_format($this->total(), 2) }}</span>
                        </button>
                    @else
                        <button type="button" disabled class="pos-pay-button">
                            <i class="fa-solid fa-cash-register"></i>
                            <span>Bs. 0.00</span>
                        </button>
                    @endif

                    <button type="button"
                        wire:click="cancelarCompra"
                        class="pos-action-btn btn-cancel"
                        title="Cancelar compra">
                        <i class="fa-solid fa-ban"></i>
                    </button>
                </div>
            </div>
        </div>
    </footer>

    <!-- Barra inferior fija para móvil estilo FADI: [Cancelar] [Carrito] [Pagar] -->
    <div class="pos-mobile-action-bar">
        <button type="button"
            wire:click="cancelarCompra"
            class="pos-mobile-action-btn btn-cancel"
            title="Cancelar Compra">
            <i class="fa-solid fa-ban" style="font-size: 1.15rem;"></i>
        </button>

        <button type="button"
            @click="mostrarCarritoMovil = !mostrarCarritoMovil"
            class="pos-mobile-action-btn btn-cart"
            :class="{ 'active': mostrarCarritoMovil }"
            :title="mostrarCarritoMovil ? 'Ver Catálogo' : 'Ver Carrito'">
            <i class="fa-solid" :class="mostrarCarritoMovil ? 'fa-boxes-stacked' : 'fa-cart-shopping'" style="font-size: 1.15rem;"></i>
            @if(count($items) > 0)
                <span class="cart-badge">{{ count($items) }}</span>
            @endif
        </button>

        @if(count($items) > 0)
            <button type="button" wire:click="iniciarCompletarCompra" class="pos-mobile-pay-btn" title="Completar Compra">
                <i class="fa-solid fa-cash-register"></i>
                <span>Bs. {{ number_format($this->total(), 2) }}</span>
            </button>
        @else
            <button type="button" disabled class="pos-mobile-pay-btn">
                <i class="fa-solid fa-cash-register"></i>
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
                // ESC para retroceder en cualquier paso
                if (e.key === 'Escape' && $wire.pasoActual > 0) {
                    e.preventDefault();
                    $wire.call('retrocederPaso');
                    return;
                }

                // Paso 1: Fecha
                if ($wire.pasoActual === 1) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        $wire.call('avanzarPaso1');
                    }
                }

                // Paso 2: Proveedor (Enter para avanzar sin proveedor si no hay búsqueda activa)
                if ($wire.pasoActual === 2) {
                    const buscarInput = document.getElementById('buscarProveedor');
                    if (e.key === 'Enter' && buscarInput && buscarInput.value === '') {
                        e.preventDefault();
                        $wire.call('avanzarPaso2SinProveedor');
                    }
                }

                // Paso 3: Añadir saldo a caja (Enter para continuar)
                if ($wire.pasoActual === 3) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        $wire.call('avanzarPaso3');
                    }
                }

                // Paso 4: Procesar pago (Enter para procesar)
                if ($wire.pasoActual === 4 && !$wire.procesandoPago) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        $wire.call('procesarPago');
                    }
                }

                // Atajo global Ctrl+Enter para iniciar la secuencia de pago
                if (e.key === 'Enter' && e.ctrlKey && $wire.pasoActual === 0) {
                    e.preventDefault();
                    $wire.call('iniciarCompletarCompra');
                }
            });

            // Observador de cambios para mantener el foco en los inputs correctos
            Livewire.hook('morph.updated', ({ el, component }) => {
                setTimeout(() => {
                    // Enfocar input de monto cuando aparece (método de pago a crédito)
                    const montoPagoInput = document.getElementById('montoPago');
                    if (montoPagoInput && document.activeElement !== montoPagoInput) {
                        montoPagoInput.focus();
                        montoPagoInput.select();
                    }

                    // Enfocar input de monto efectivo cuando aparece
                    const montoPagoEfectivoInput = document.getElementById('montoPagoEfectivo');
                    if (montoPagoEfectivoInput && document.activeElement !== montoPagoEfectivoInput) {
                        montoPagoEfectivoInput.focus();
                        montoPagoEfectivoInput.select();
                    }

                    // Enfocar campo nombre cuando aparece formulario nuevo proveedor
                    const nuevoProveedorNombre = document.getElementById('nuevoProveedorNombre');
                    if (nuevoProveedorNombre && document.activeElement !== nuevoProveedorNombre) {
                        nuevoProveedorNombre.focus();
                    }
                }, 50);
            });

            // Al finalizar compra con auto-impresión DS Printer: redirigir tras lanzar print://
            $wire.on('abrir-ticket-compra-y-redirigir', () => {
                setTimeout(() => {
                    window.location.href = '{{ route("compras") }}';
                }, 500);
            });
        </script>
    @endscript
</div>
