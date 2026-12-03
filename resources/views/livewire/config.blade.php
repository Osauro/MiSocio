<div>
    <div class="container-fluid" style="padding-top: 0 !important;">
        <div class="row starter-main" style="margin-top: 0 !important;">
            <div class="col-sm-12" style="padding-top: 0 !important;">
                <div class="card" style="margin-top: 0 !important;">
                    <div class="card-header card-no-border pb-0">
                        <div class="header-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <h3 class="mb-0">
                                <i class="fa-solid fa-cog me-2"></i>
                                Configuración del Sistema
                            </h3>
                        </div>
                    </div>

                    <div class="card-body pt-3">
                        <!-- Tabs de navegación — solo PC -->
                        <ul class="nav nav-tabs nav-primary d-none d-md-flex" id="configTabs" role="tablist"
                            style="list-style: none; padding-left: 0;">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ $activeTab === 'general' ? 'active' : '' }}"
                                    wire:click="setTab('general')" type="button">
                                    <i class="fa-solid fa-gear me-1"></i>General
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ $activeTab === 'impresion' ? 'active' : '' }}"
                                    wire:click="setTab('impresion')" type="button">
                                    <i class="fa-solid fa-print me-1"></i>Impresión
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ $activeTab === 'whatsapp' ? 'active' : '' }}"
                                    wire:click="setTab('whatsapp')" type="button">
                                    <i class="fa-brands fa-whatsapp me-1"></i>WhatsApp
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ $activeTab === 'modulos' ? 'active' : '' }}"
                                    wire:click="setTab('modulos')" type="button">
                                    <i class="fa-solid fa-puzzle-piece me-1"></i>Módulos
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ $activeTab === 'importacion' ? 'active' : '' }}"
                                    wire:click="setTab('importacion')" type="button">
                                    <i class="fa-solid fa-file-import me-1"></i>Importación
                                </button>
                            </li>
                        </ul>

                        <!-- Navegación móvil — grilla de botones -->
                        <div class="d-grid d-md-none mb-3"
                            style="grid-template-columns: repeat(5, 1fr); display: grid; gap: 8px;">
                            <button type="button" wire:click="setTab('general')"
                                class="btn btn-sm d-flex flex-column align-items-center justify-content-center py-2 gap-1 {{ $activeTab === 'general' ? 'btn-primary' : 'btn-outline-secondary' }}"
                                style="font-size: 0.65rem;">
                                <i class="fa-solid fa-gear" style="font-size: 1.2rem;"></i>
                                General
                            </button>
                            <button type="button" wire:click="setTab('impresion')"
                                class="btn btn-sm d-flex flex-column align-items-center justify-content-center py-2 gap-1 {{ $activeTab === 'impresion' ? 'btn-primary' : 'btn-outline-secondary' }}"
                                style="font-size: 0.65rem;">
                                <i class="fa-solid fa-print" style="font-size: 1.2rem;"></i>
                                Impresión
                            </button>
                            <button type="button" wire:click="setTab('whatsapp')"
                                class="btn btn-sm d-flex flex-column align-items-center justify-content-center py-2 gap-1 {{ $activeTab === 'whatsapp' ? 'btn-success' : 'btn-outline-secondary' }}"
                                style="font-size: 0.65rem;">
                                <i class="fa-brands fa-whatsapp" style="font-size: 1.2rem;"></i>
                                WhatsApp
                            </button>
                            <button type="button" wire:click="setTab('modulos')"
                                class="btn btn-sm d-flex flex-column align-items-center justify-content-center py-2 gap-1 {{ $activeTab === 'modulos' ? 'btn-warning' : 'btn-outline-secondary' }}"
                                style="font-size: 0.65rem;">
                                <i class="fa-solid fa-puzzle-piece" style="font-size: 1.2rem;"></i>
                                Módulos
                            </button>
                            <button type="button" wire:click="setTab('importacion')"
                                class="btn btn-sm d-flex flex-column align-items-center justify-content-center py-2 gap-1 {{ $activeTab === 'importacion' ? 'btn-warning' : 'btn-outline-secondary' }}"
                                style="font-size: 0.65rem;">
                                <i class="fa-solid fa-file-import" style="font-size: 1.2rem;"></i>
                                Importar
                            </button>
                        </div>

                        <!-- Contenido de los tabs -->
                        <div class="tab-content mt-4">

                            <!-- Tab General -->
                            @if ($activeTab === 'general')
                                <div class="tab-pane fade show active">
                                    <div class="row">
                                        <!-- Datos de la Tienda -->
                                        <div class="col-md-6 mb-3">
                                            <div class="card border shadow-sm h-100">
                                                <div class="card-header bg-primary text-white">
                                                    <h5 class="mb-0">
                                                        <i class="fa-solid fa-store me-2"></i>
                                                        Datos de la Tienda
                                                    </h5>
                                                </div>
                                                <div class="card-body">
                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Nombre de la
                                                            Tienda</label>
                                                        <input type="text" class="form-control"
                                                            wire:model="nombre_tienda" wire:blur="guardarGeneral"
                                                            placeholder="Ej: Mi Tienda">
                                                        @error('nombre_tienda')
                                                            <span class="text-danger small">{{ $message }}</span>
                                                        @enderror
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Dirección</label>
                                                        <input type="text" class="form-control"
                                                            wire:model="direccion" wire:blur="guardarGeneral"
                                                            placeholder="Ej: Av. Principal #123">
                                                        @error('direccion')
                                                            <span class="text-danger small">{{ $message }}</span>
                                                        @enderror
                                                    </div>
                                                    <div class="row mb-3">
                                                        <div class="col-6">
                                                            <label class="form-label fw-semibold">
                                                                <i class="fa-solid fa-location-dot me-1 text-danger"></i>Latitud
                                                            </label>
                                                            <input type="text" class="form-control"
                                                                wire:model="latitud" wire:blur="guardarGeneral"
                                                                placeholder="Ej: -17.783327">
                                                        </div>
                                                        <div class="col-6">
                                                            <label class="form-label fw-semibold">
                                                                <i class="fa-solid fa-location-dot me-1 text-danger"></i>Longitud
                                                            </label>
                                                            <input type="text" class="form-control"
                                                                wire:model="longitud" wire:blur="guardarGeneral"
                                                                placeholder="Ej: -63.182132">
                                                        </div>
                                                        <div class="col-12">
                                                            <small class="text-muted">Opcional. Se usará para enviar un link de Google Maps en notificaciones de préstamos.</small>
                                                        </div>
                                                    </div>
                                                    <div class="row">
                                                        <div class="col-6">
                                                            <div class="mb-3">
                                                                <label class="form-label fw-semibold">Teléfono</label>
                                                                <input type="text" class="form-control"
                                                                    wire:model="telefono" wire:blur="guardarGeneral"
                                                                    placeholder="77712345">
                                                                @error('telefono')
                                                                    <span
                                                                        class="text-danger small">{{ $message }}</span>
                                                                @enderror
                                                            </div>
                                                        </div>
                                                        <div class="col-6">
                                                            <div class="mb-3">
                                                                <label class="form-label fw-semibold">NIT</label>
                                                                <input type="text" class="form-control"
                                                                    wire:model="nit" wire:blur="guardarGeneral"
                                                                    placeholder="1234567890">
                                                                @error('nit')
                                                                    <span
                                                                        class="text-danger small">{{ $message }}</span>
                                                                @enderror
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="mb-0">
                                                        <label class="form-label fw-semibold">Email</label>
                                                        <input type="email" class="form-control" wire:model="email"
                                                            wire:blur="guardarGeneral"
                                                            placeholder="tienda@ejemplo.com">
                                                        @error('email')
                                                            <span class="text-danger small">{{ $message }}</span>
                                                        @enderror
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Datos del Propietario -->
                                        <div class="col-md-6 mb-3">
                                            <div class="card border shadow-sm">
                                                <div class="card-header bg-success text-white">
                                                    <h5 class="mb-0">
                                                        <i class="fa-solid fa-user-tie me-2"></i>
                                                        Datos del Propietario
                                                    </h5>
                                                </div>
                                                <div class="card-body">
                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Nombre del
                                                            Propietario</label>
                                                        <input type="text" class="form-control"
                                                            wire:model="propietario_nombre" wire:blur="guardarGeneral"
                                                            placeholder="Nombre completo">
                                                        @error('propietario_nombre')
                                                            <span class="text-danger small">{{ $message }}</span>
                                                        @enderror
                                                    </div>
                                                    <div class="mb-0">
                                                        <label class="form-label fw-semibold">Celular del
                                                            Propietario</label>
                                                        <div class="input-group">
                                                            <span class="input-group-text"><i
                                                                    class="fa-brands fa-whatsapp"></i></span>
                                                            <select class="form-select flex-grow-0" style="max-width:110px"
                                                                wire:model="propietario_celular_prefijo"
                                                                wire:change="guardarGeneral">
                                                                <option value="591">🇧🇴 +591</option>
                                                                <option value="54">🇦🇷 +54</option>
                                                                <option value="55">🇧🇷 +55</option>
                                                                <option value="56">🇨🇱 +56</option>
                                                                <option value="57">🇨🇴 +57</option>
                                                                <option value="51">🇵🇪 +51</option>
                                                                <option value="595">🇵🇾 +595</option>
                                                                <option value="598">🇺🇾 +598</option>
                                                                <option value="58">🇻🇪 +58</option>
                                                                <option value="593">🇪🇨 +593</option>
                                                                <option value="52">🇲🇽 +52</option>
                                                                <option value="1">🇺🇸 +1</option>
                                                            </select>
                                                            <input type="text" class="form-control"
                                                                wire:model="propietario_celular"
                                                                wire:blur="guardarGeneral" placeholder="73010688">
                                                        </div>
                                                        @error('propietario_celular')
                                                            <span class="text-danger small">{{ $message }}</span>
                                                        @enderror
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Configuración de Sueldos -->
                                            <div class="card border shadow-sm mt-3">
                                                <div class="card-header bg-info text-white">
                                                    <h5 class="mb-0">
                                                        <i class="fa-solid fa-money-bill-wave me-2"></i>
                                                        Configuración de Sueldos
                                                    </h5>
                                                </div>
                                                <div class="card-body">
                                                    <div class="mb-0">
                                                        <label class="form-label fw-semibold">Sueldo Base (Bs.)</label>
                                                        <div class="input-group">
                                                            <span class="input-group-text">Bs.</span>
                                                            <input type="number" step="0.01" class="form-control"
                                                                wire:model="sueldo_base" wire:blur="guardarGeneral"
                                                                placeholder="0.00">
                                                        </div>
                                                        <small class="text-muted">Sueldo base mensual para
                                                            cálculos</small>
                                                        @error('sueldo_base')
                                                            <span class="text-danger small">{{ $message }}</span>
                                                        @enderror
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                </div>
                            @endif

                            <!-- Tab Impresión — DS Printer UniversalJob v3 (estándar FADI) -->
                            @if ($activeTab === 'impresion')
                                @php
                                    $ua = request()->header('User-Agent', '');
                                    $dlAndroid = (bool) preg_match('/android/i', $ua);
                                    $dlIOS = !$dlAndroid && (bool) preg_match('/iphone|ipad|ipod/i', $ua);
                                    $dlWindows = !$dlAndroid && !$dlIOS && (bool) preg_match('/windows/i', $ua);
                                    $urlWin = config('print_agent.download_windows', 'https://dieguitosoft.com/windows/ds-printer');
                                    $urlApk = config('print_agent.download_android', 'https://dieguitosoft.com/dsprinter');

                                    $dsModules = [];
                                    if (ventasHabilitados()) {
                                        $dsModules['ventas'] = [
                                            'label'          => 'Ventas (POS)',
                                            'icon'           => 'fa-solid fa-cart-shopping',
                                            'color'          => '#10b981',
                                            'printer_prop'   => 'impresora_ventas',
                                            'paper_prop'     => 'papel_tamano_ventas',
                                            'auto_prop'      => 'impresion_auto_venta',
                                            'logo_prop'      => 'logo_ventas',
                                            'qr_prop'        => 'qr_ventas',
                                            'qr_url_prop'    => 'qr_url_ventas',
                                            'footer_prop'    => 'footer_ventas',
                                            'test_method'    => 'imprimirUltimaVenta',
                                            'auto_label'     => 'al finalizar venta',
                                            'qr_label'       => 'URL / Enlace del QR',
                                            'qr_placeholder' => 'Vacío = ticket digital oficial ({id}, {folio}, {total})',
                                            'qr_hint'        => 'Ticket digital. Variables: {id}, {folio}, {total}, {ticket_url}.',
                                        ];
                                    }
                                    if (comprasHabilitados()) {
                                        $dsModules['compras'] = [
                                            'label'          => 'Compras',
                                            'icon'           => 'fa-solid fa-basket-shopping',
                                            'color'          => '#6366f1',
                                            'printer_prop'   => 'impresora_compras',
                                            'paper_prop'     => 'papel_tamano_compras',
                                            'auto_prop'      => 'impresion_auto_compra',
                                            'logo_prop'      => 'logo_compras',
                                            'qr_prop'        => 'qr_compras',
                                            'qr_url_prop'    => 'qr_url_compras',
                                            'footer_prop'    => 'footer_compras',
                                            'test_method'    => 'imprimirUltimaCompra',
                                            'auto_label'     => 'al finalizar compra',
                                            'qr_label'       => 'URL / Enlace del QR',
                                            'qr_placeholder' => 'https://... (comprobante o portal de compras)',
                                            'qr_hint'        => 'Enlace web, comprobante o contacto de proveedores.',
                                        ];
                                    }
                                    if (prestamosHabilitados()) {
                                        $dsModules['prestamos'] = [
                                            'label'          => 'Préstamos',
                                            'icon'           => 'fa-solid fa-hand-holding-dollar',
                                            'color'          => '#f59e0b',
                                            'printer_prop'   => 'impresora_prestamos',
                                            'paper_prop'     => 'papel_tamano_prestamos',
                                            'auto_prop'      => 'impresion_auto_prestamo',
                                            'logo_prop'      => 'logo_prestamos',
                                            'qr_prop'        => 'qr_prestamos',
                                            'qr_url_prop'    => 'qr_url_prestamos',
                                            'footer_prop'    => 'footer_prestamos',
                                            'test_method'    => 'imprimirUltimoPrestamo',
                                            'auto_label'     => 'al finalizar préstamo',
                                            'qr_label'       => 'QR de Ubicación (Google Maps)',
                                            'qr_placeholder' => 'https://maps.app.goo.gl/... (o vacío = lat/lng de la tienda)',
                                            'qr_hint'        => 'Enlace a Google Maps para devoluciones. Si queda vacío usa la ubicación configurada en General.',
                                        ];
                                    }
                                    if (comprasHabilitados()) {
                                        $dsModules['inventarios'] = [
                                            'label'          => 'Inventarios',
                                            'icon'           => 'fa-solid fa-boxes-stacked',
                                            'color'          => '#06b6d4',
                                            'printer_prop'   => 'impresora_inventario',
                                            'paper_prop'     => 'papel_tamano_inventario',
                                            'auto_prop'      => 'impresion_auto_inventario',
                                            'logo_prop'      => 'logo_inventario',
                                            'qr_prop'        => 'qr_inventario',
                                            'qr_url_prop'    => 'qr_url_inventario',
                                            'footer_prop'    => 'footer_inventario',
                                            'test_method'    => 'imprimirUltimoInventario',
                                            'auto_label'     => 'al finalizar inventario',
                                            'qr_label'       => 'URL / Enlace del QR',
                                            'qr_placeholder' => 'https://... (enlace a reporte de inventario)',
                                            'qr_hint'        => 'Enlace al reporte digital o portal de inventario.',
                                        ];
                                    }
                                @endphp

                                <div class="tab-pane fade show active">
                                    {{-- Banner superior compacto DS Printer UniversalJob v3 --}}
                                    <div class="card border shadow-sm mb-3">
                                        <div class="card-body py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                                            <div class="d-flex align-items-center gap-2 min-w-0">
                                                <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0"
                                                     style="width: 38px; height: 38px; background: var(--ms-primary-soft); color: var(--ms-primary);">
                                                    <i class="fa-solid fa-print fs-5"></i>
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                                        <span class="fw-bold" style="font-size: 0.94rem;">DS Printer</span>
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.68rem;">
                                                            Protocolo print:// · UniversalJob v3
                                                        </span>
                                                    </div>
                                                    <small class="text-muted d-block" style="font-size: 0.75rem;">
                                                        Impresión térmica directa sin agente HTTP ni claves AES. Corte, cajón y logo se gestionan desde el perfil en DS Printer.
                                                    </small>
                                                </div>
                                            </div>

                                            <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                                                <button type="button"
                                                        class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1"
                                                        wire:click="impresionPrueba('ventas')"
                                                        wire:loading.attr="disabled">
                                                    <i class="fa-solid fa-vial"></i>
                                                    <span>Imprimir Prueba</span>
                                                </button>

                                                @if ($dlWindows)
                                                    <a href="{{ $urlWin }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1">
                                                        <i class="fa-brands fa-windows"></i>
                                                        <span>DS Printer Windows</span>
                                                    </a>
                                                @elseif ($dlAndroid)
                                                    <a href="{{ $urlApk }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-success d-inline-flex align-items-center gap-1">
                                                        <i class="fa-brands fa-android"></i>
                                                        <span>DS Printer Android</span>
                                                    </a>
                                                @elseif ($dlIOS)
                                                    <span class="badge bg-warning text-dark">
                                                        <i class="fa-brands fa-apple me-1"></i>iOS no compatible con DS Printer
                                                    </span>
                                                @else
                                                    <a href="{{ $urlWin }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1">
                                                        <i class="fa-brands fa-windows"></i>
                                                        <span>Windows</span>
                                                    </a>
                                                    <a href="{{ $urlApk }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-success d-inline-flex align-items-center gap-1">
                                                        <i class="fa-brands fa-android"></i>
                                                        <span>Android</span>
                                                    </a>
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Tarjetas independientes por módulo (estilo FADI) --}}
                                    <div class="row g-3 mb-3">
                                        @foreach ($dsModules as $modKey => $modCfg)
                                            <div class="col-12 col-md-6 col-xl-3" wire:key="ds-mod-{{ $modKey }}">
                                                <div class="card border shadow-sm h-100 mb-0" style="border-top: 3px solid {{ $modCfg['color'] }} !important;">
                                                    <div class="card-header py-2 px-3 d-flex align-items-center justify-content-between gap-2">
                                                        <div class="d-flex align-items-center gap-2 min-w-0">
                                                            <i class="{{ $modCfg['icon'] }}" style="color: {{ $modCfg['color'] }}; font-size: 1rem;"></i>
                                                            <span class="fw-bold small text-truncate">{{ $modCfg['label'] }}</span>
                                                        </div>
                                                        <button type="button"
                                                                class="btn btn-sm ms-modal-neutral-btn py-0 px-2"
                                                                style="font-size: 0.72rem;"
                                                                wire:click="{{ $modCfg['test_method'] }}"
                                                                wire:loading.attr="disabled"
                                                                title="Probar impresión de {{ $modCfg['label'] }}">
                                                            <i class="fa-solid fa-print me-1"></i>Probar
                                                            <span wire:loading wire:target="{{ $modCfg['test_method'] }}">
                                                                <i class="fa-solid fa-spinner fa-spin ms-1"></i>
                                                            </span>
                                                        </button>
                                                    </div>

                                                    <div class="card-body p-3 d-flex flex-column gap-2">
                                                        {{-- Auto-imprimir --}}
                                                        <div class="d-flex align-items-center justify-content-between px-2 py-2 rounded-3"
                                                             style="background: var(--ms-surface-elevated); border: 1px solid var(--ms-card-border);"
                                                             title="Imprimir automáticamente {{ $modCfg['auto_label'] }}">
                                                            <span class="small fw-semibold" style="font-size: 0.78rem;">Auto-imprimir</span>
                                                            <div class="form-check form-switch mb-0">
                                                                <input class="form-check-input"
                                                                       type="checkbox"
                                                                       role="switch"
                                                                       id="ds_auto_{{ $modKey }}"
                                                                       wire:model="{{ $modCfg['auto_prop'] }}"
                                                                       wire:change="guardarImpresion">
                                                            </div>
                                                        </div>

                                                        {{-- Perfil / Impresora DS Printer --}}
                                                        <div>
                                                            <label class="form-label small fw-semibold mb-1" for="ds_printer_{{ $modKey }}" style="font-size: 0.76rem;">
                                                                <i class="fa-solid fa-print text-muted me-1"></i>Perfil / Impresora DS Printer
                                                            </label>
                                                            <input type="text"
                                                                   id="ds_printer_{{ $modKey }}"
                                                                   class="form-control form-control-sm"
                                                                   wire:model.blur="{{ $modCfg['printer_prop'] }}"
                                                                   wire:change="guardarImpresion"
                                                                   placeholder="(usa perfil predeterminado)">
                                                        </div>

                                                        {{-- Tamaño de papel --}}
                                                        <div>
                                                            <label class="form-label small fw-semibold mb-1" for="ds_paper_{{ $modKey }}" style="font-size: 0.76rem;">
                                                                <i class="fa-solid fa-scroll text-muted me-1"></i>Tamaño Papel
                                                            </label>
                                                            <select id="ds_paper_{{ $modKey }}"
                                                                    class="form-select form-select-sm"
                                                                    wire:model="{{ $modCfg['paper_prop'] }}"
                                                                    wire:change="guardarImpresion">
                                                                <option value="80mm">80mm (48 col)</option>
                                                                <option value="58mm">58mm (32 col)</option>
                                                            </select>
                                                        </div>

                                                        {{-- Switches: Logo, QR, Pie --}}
                                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2 mt-1 border-top"
                                                             style="border-color: var(--ms-divider) !important; font-size: 0.76rem;">
                                                            <label class="form-check form-switch d-inline-flex align-items-center gap-1 mb-0"
                                                                   style="cursor: pointer;" title="Imprimir el logo configurado en DS Printer">
                                                                <input class="form-check-input mt-0"
                                                                       type="checkbox"
                                                                       role="switch"
                                                                       wire:model="{{ $modCfg['logo_prop'] }}"
                                                                       wire:change="guardarImpresion">
                                                                <span class="text-muted"><i class="fa-solid fa-image me-1"></i>Logo</span>
                                                            </label>

                                                            <label class="form-check form-switch d-inline-flex align-items-center gap-1 mb-0"
                                                                   style="cursor: pointer;" title="Habilitar código QR nativo en DS Printer">
                                                                <input class="form-check-input mt-0"
                                                                       type="checkbox"
                                                                       role="switch"
                                                                       wire:model.live="{{ $modCfg['qr_prop'] }}"
                                                                       wire:change="guardarImpresion">
                                                                <span class="text-muted"><i class="fa-solid fa-qrcode text-primary me-1"></i>QR</span>
                                                            </label>

                                                            <label class="form-check form-switch d-inline-flex align-items-center gap-1 mb-0"
                                                                   style="cursor: pointer;" title="Imprimir pie de ticket con mensaje y propietario">
                                                                <input class="form-check-input mt-0"
                                                                       type="checkbox"
                                                                       role="switch"
                                                                       wire:model="{{ $modCfg['footer_prop'] }}"
                                                                       wire:change="guardarImpresion">
                                                                <span class="text-muted"><i class="fa-solid fa-receipt text-warning me-1"></i>Pie</span>
                                                            </label>
                                                        </div>

                                                        {{-- URL del QR (solo cuando QR está activo) --}}
                                                        @if ($this->{$modCfg['qr_prop']})
                                                            <div class="pt-2 mt-1" style="border-top: 1px dashed var(--ms-card-border);">
                                                                <label class="form-label small fw-semibold mb-1 d-flex align-items-center justify-content-between"
                                                                       for="ds_qr_url_{{ $modKey }}" style="font-size: 0.74rem;">
                                                                    <span>
                                                                        <i class="{{ $modKey === 'prestamos' ? 'fa-solid fa-location-dot text-danger' : 'fa-solid fa-link text-primary' }} me-1"></i>
                                                                        {{ $modCfg['qr_label'] }}
                                                                    </span>
                                                                    @if ($modKey === 'prestamos')
                                                                        <span class="badge bg-warning text-dark" style="font-size: 0.62rem;">Maps</span>
                                                                    @endif
                                                                </label>
                                                                <input type="text"
                                                                       id="ds_qr_url_{{ $modKey }}"
                                                                       class="form-control form-control-sm"
                                                                       wire:model.blur="{{ $modCfg['qr_url_prop'] }}"
                                                                       wire:change="guardarImpresion"
                                                                       placeholder="{{ $modCfg['qr_placeholder'] }}">
                                                                <small class="text-muted d-block mt-1" style="font-size: 0.68rem;">
                                                                    {{ $modCfg['qr_hint'] }}
                                                                </small>
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>

                                    {{-- Fila inferior: Perfil Global & Personalización del Pie de Ticket --}}
                                    <div class="card border shadow-sm">
                                        <div class="card-header py-2 px-3 d-flex align-items-center gap-2">
                                            <i class="fa-solid fa-receipt text-warning"></i>
                                            <div>
                                                <h6 class="mb-0 fw-bold" style="font-size: 0.92rem;">Perfil Global DS Printer &amp; Pie de Ticket</h6>
                                                <small class="text-muted" style="font-size: 0.74rem;">
                                                    Valores predeterminados y datos centrados que aparecen al final de cada comprobante térmico.
                                                </small>
                                            </div>
                                        </div>
                                        <div class="card-body p-3">
                                            <div class="row g-3">
                                                <div class="col-12 col-md-4">
                                                    <label class="form-label small fw-semibold mb-1">
                                                        <i class="fa-solid fa-sliders text-muted me-1"></i>Perfil Predeterminado DS Printer
                                                    </label>
                                                    <input type="text"
                                                           class="form-control form-control-sm"
                                                           wire:model.blur="impresora_nombre"
                                                           wire:change="guardarImpresion"
                                                           placeholder="Ej: MiSocio, POS-80">
                                                    <small class="text-muted" style="font-size: 0.72rem;">
                                                        Se usa si un módulo no define su propio perfil.
                                                    </small>
                                                </div>

                                                <div class="col-12 col-md-4">
                                                    <label class="form-label small fw-semibold mb-1">
                                                        <i class="fa-solid fa-scroll text-muted me-1"></i>Papel por Defecto
                                                    </label>
                                                    <select class="form-select form-select-sm"
                                                            wire:model="papel_tamano"
                                                            wire:change="guardarImpresion">
                                                        <option value="80mm">80 mm — 48 columnas</option>
                                                        <option value="58mm">58 mm — 32 columnas</option>
                                                    </select>
                                                    <small class="text-muted" style="font-size: 0.72rem;">
                                                        Ancho base para tickets de prueba y respaldo.
                                                    </small>
                                                </div>

                                                <div class="col-12 col-md-4">
                                                    <label class="form-label small fw-semibold mb-1">
                                                        <i class="fa-solid fa-comment-dots text-muted me-1"></i>Mensaje de Pie de Ticket
                                                    </label>
                                                    <input type="text"
                                                           class="form-control form-control-sm"
                                                           wire:model.blur="ticket_footer_texto"
                                                           wire:change="guardarImpresion"
                                                           placeholder="¡Gracias por su compra!">
                                                    <small class="text-muted" style="font-size: 0.72rem;">
                                                        Opcional. Si queda vacío usa el mensaje del módulo.
                                                    </small>
                                                </div>

                                                <div class="col-12 col-md-6">
                                                    <label class="form-label small fw-semibold mb-1">
                                                        <i class="fa-solid fa-user-tie text-muted me-1"></i>Gerente / Propietario
                                                    </label>
                                                    <input type="text"
                                                           class="form-control form-control-sm"
                                                           wire:model.blur="propietario_nombre"
                                                           wire:change="guardarImpresion"
                                                           placeholder="Nombre completo del propietario">
                                                    <small class="text-muted" style="font-size: 0.72rem;">
                                                        Impreso centrado bajo <strong>GERENTE PROPIETARIO</strong> en el pie.
                                                    </small>
                                                </div>

                                                <div class="col-12 col-md-6">
                                                    <label class="form-label small fw-semibold mb-1">
                                                        <i class="fa-solid fa-phone text-muted me-1"></i>Teléfono / Celular de Atención
                                                    </label>
                                                    <input type="text"
                                                           class="form-control form-control-sm"
                                                           wire:model.blur="propietario_celular"
                                                           wire:change="guardarImpresion"
                                                           placeholder="+591 7XXXXXXX">
                                                    <small class="text-muted" style="font-size: 0.72rem;">
                                                        Número de contacto impreso al pie del ticket.
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            <!-- Tab WhatsApp -->
                            @if ($activeTab === 'whatsapp')
                                <div class="tab-pane fade show active">

                                    {{-- Aviso si no hay credenciales de Green API --}}
                                    @if (!$this->greenApiConfigurado)
                                        <div class="alert alert-warning d-flex align-items-center gap-2 mb-3 py-2">
                                            <i class="fab fa-whatsapp fs-5"></i>
                                            <div class="small">
                                                Las credenciales de <strong>Green API</strong> no están configuradas en el servidor.
                                                Las notificaciones de WhatsApp no estarán disponibles hasta configurar
                                                <code>GREENAPI_INSTANCE_ID</code> y <code>GREENAPI_API_TOKEN</code> en el archivo <code>.env</code>.
                                            </div>
                                        </div>
                                    @endif

                                    {{-- Etiqueta de sección Ventas --}}
                                    <p class="text-uppercase fw-bold text-muted small mb-2 mt-1">
                                        <i class="fa-solid fa-cart-shopping me-1"></i>Ventas
                                    </p>
                                    <div class="row g-3 mb-4">

                                        {{-- Notificar ventas --}}
                                        <div class="col-6 col-md-4 col-lg-2">
                                            <label for="greenApiNotifVentas"
                                                class="card border h-100 shadow-sm p-3 cursor-pointer text-center
                                                    {{ $greenapi_notif_ventas ? 'border-success bg-success bg-opacity-10' : '' }}"
                                                style="cursor:pointer;">
                                                <div class="fs-2 mb-2 {{ $greenapi_notif_ventas ? 'text-white' : 'text-secondary' }}">
                                                    <i class="fa-solid fa-receipt"></i>
                                                </div>
                                                <div class="fw-semibold small lh-sm mb-2">Notificar ventas</div>
                                                <div class="form-check form-switch d-flex justify-content-center mb-0">
                                                    <input class="form-check-input" type="checkbox"
                                                        wire:model="greenapi_notif_ventas"
                                                        wire:change="toggleNotifVentas"
                                                        id="greenApiNotifVentas"
                                                        {{ !$this->greenApiConfigurado ? 'disabled' : '' }}
                                                        style="width:2.5rem;height:1.3rem;">
                                                </div>
                                            </label>
                                        </div>

                                        {{-- Notificar venta a crédito --}}
                                        <div class="col-6 col-md-4 col-lg-2">
                                            <label for="greenApiNotifCredito"
                                                class="card border h-100 shadow-sm p-3 text-center
                                                    {{ $greenapi_notif_credito ? 'border-success bg-success bg-opacity-10' : '' }}"
                                                style="cursor:pointer;">
                                                <div class="fs-2 mb-2 {{ $greenapi_notif_credito ? 'text-white' : 'text-secondary' }}">
                                                    <i class="fa-solid fa-credit-card"></i>
                                                </div>
                                                <div class="fw-semibold small lh-sm mb-2">Notificar venta a crédito al cliente</div>
                                                <div class="form-check form-switch d-flex justify-content-center mb-0">
                                                    <input class="form-check-input" type="checkbox"
                                                        wire:model="greenapi_notif_credito"
                                                        wire:change="guardarWhatsApp"
                                                        id="greenApiNotifCredito"
                                                        {{ !$this->greenApiConfigurado ? 'disabled' : '' }}
                                                        style="width:2.5rem;height:1.3rem;">
                                                </div>
                                            </label>
                                        </div>

                                        {{-- Notificar pago de crédito --}}
                                        <div class="col-6 col-md-4 col-lg-2">
                                            <label for="greenApiNotifPagoCredito"
                                                class="card border h-100 shadow-sm p-3 text-center
                                                    {{ $greenapi_notif_pago_credito ? 'border-success bg-success bg-opacity-10' : '' }}"
                                                style="cursor:pointer;">
                                                <div class="fs-2 mb-2 {{ $greenapi_notif_pago_credito ? 'text-white' : 'text-secondary' }}">
                                                    <i class="fa-solid fa-money-bill-wave"></i>
                                                </div>
                                                <div class="fw-semibold small lh-sm mb-2">Notificar pago de crédito al cliente</div>
                                                <div class="form-check form-switch d-flex justify-content-center mb-0">
                                                    <input class="form-check-input" type="checkbox"
                                                        wire:model="greenapi_notif_pago_credito"
                                                        wire:change="guardarWhatsApp"
                                                        id="greenApiNotifPagoCredito"
                                                        {{ !$this->greenApiConfigurado ? 'disabled' : '' }}
                                                        style="width:2.5rem;height:1.3rem;">
                                                </div>
                                            </label>
                                        </div>

                                    </div>

                                    {{-- Etiqueta de sección Préstamos --}}
                                    <p class="text-uppercase fw-bold text-muted small mb-2">
                                        <i class="fa-solid fa-hand-holding me-1"></i>Préstamos
                                    </p>
                                    <div class="row g-3">

                                        {{-- Nuevo préstamo --}}
                                        <div class="col-6 col-md-4 col-lg-2">
                                            <label for="greenApiNotifPrestamo"
                                                class="card border h-100 shadow-sm p-3 text-center
                                                    {{ $greenapi_notif_prestamo ? 'border-success bg-success bg-opacity-10' : '' }}"
                                                style="cursor:pointer;">
                                                <div class="fs-2 mb-2 {{ $greenapi_notif_prestamo ? 'text-white' : 'text-secondary' }}">
                                                    <i class="fa-solid fa-box-open"></i>
                                                </div>
                                                <div class="fw-semibold small lh-sm mb-2">Notificar nuevo préstamo al cliente</div>
                                                <div class="form-check form-switch d-flex justify-content-center mb-0">
                                                    <input class="form-check-input" type="checkbox"
                                                        wire:model="greenapi_notif_prestamo"
                                                        wire:change="guardarWhatsApp"
                                                        id="greenApiNotifPrestamo"
                                                        {{ !$this->greenApiConfigurado ? 'disabled' : '' }}
                                                        style="width:2.5rem;height:1.3rem;">
                                                </div>
                                            </label>
                                        </div>

                                        {{-- Devolución --}}
                                        <div class="col-6 col-md-4 col-lg-2">
                                            <label for="greenApiNotifDevolucionPrestamo"
                                                class="card border h-100 shadow-sm p-3 text-center
                                                    {{ $greenapi_notif_devolucion_prestamo ? 'border-success bg-success bg-opacity-10' : '' }}"
                                                style="cursor:pointer;">
                                                <div class="fs-2 mb-2 {{ $greenapi_notif_devolucion_prestamo ? 'text-white' : 'text-secondary' }}">
                                                    <i class="fa-solid fa-rotate-left"></i>
                                                </div>
                                                <div class="fw-semibold small lh-sm mb-2">Notificar devolución de préstamo al cliente</div>
                                                <div class="form-check form-switch d-flex justify-content-center mb-0">
                                                    <input class="form-check-input" type="checkbox"
                                                        wire:model="greenapi_notif_devolucion_prestamo"
                                                        wire:change="guardarWhatsApp"
                                                        id="greenApiNotifDevolucionPrestamo"
                                                        {{ !$this->greenApiConfigurado ? 'disabled' : '' }}
                                                        style="width:2.5rem;height:1.3rem;">
                                                </div>
                                            </label>
                                        </div>

                                        {{-- Vencimiento --}}
                                        <div class="col-6 col-md-4 col-lg-2">
                                            <label for="greenApiNotifVencimientoPrestamo"
                                                class="card border h-100 shadow-sm p-3 text-center
                                                    {{ $greenapi_notif_vencimiento_prestamo ? 'border-warning bg-warning bg-opacity-10' : '' }}"
                                                style="cursor:pointer;">
                                                <div class="fs-2 mb-2 {{ $greenapi_notif_vencimiento_prestamo ? 'text-white' : 'text-secondary' }}">
                                                    <i class="fa-solid fa-clock"></i>
                                                </div>
                                                <div class="fw-semibold small lh-sm mb-2">Notificar vencimiento de préstamo al cliente</div>
                                                <div class="text-muted" style="font-size:0.7rem;">1 día antes y al vencer</div>
                                                <div class="form-check form-switch d-flex justify-content-center mb-0 mt-1">
                                                    <input class="form-check-input" type="checkbox"
                                                        wire:model="greenapi_notif_vencimiento_prestamo"
                                                        wire:change="guardarWhatsApp"
                                                        id="greenApiNotifVencimientoPrestamo"
                                                        {{ !$this->greenApiConfigurado ? 'disabled' : '' }}
                                                        style="width:2.5rem;height:1.3rem;">
                                                </div>
                                            </label>
                                        </div>

                                    </div>
                                </div>
                            @endif

                            <!-- Tab Módulos -->
                            @if ($activeTab === 'modulos')
                                <div class="tab-pane fade show active">
                                    <div class="row g-3">

                                        <!-- Módulo Ventas -->
                                        <div class="col-md-6">
                                            <div class="card border shadow-sm h-100">
                                                <div class="card-header bg-success text-white">
                                                    <h5 class="mb-0">
                                                        <i class="fa-solid fa-shopping-cart me-2"></i>
                                                        Módulo de Ventas
                                                    </h5>
                                                </div>
                                                <div class="card-body">
                                                    <!-- Habilitar módulo -->
                                                    <div class="d-flex justify-content-between align-items-center pb-3 mb-3"
                                                        :class="{ 'border-bottom': $wire.ventas_enabled }">
                                                        <div>
                                                            <p class="fw-semibold mb-0">Habilitar módulo de ventas</p>
                                                            <small class="text-muted">Si está desactivado, el menú de
                                                                Ventas desaparece y no se puede vender.</small>
                                                        </div>
                                                        <div class="form-check form-switch mb-0 ms-3">
                                                            <input class="form-check-input" type="checkbox"
                                                                role="switch" wire:model="ventas_enabled"
                                                                wire:change="guardarModulos" id="ventasEnabled"
                                                                style="width: 3rem; height: 1.5rem;">
                                                        </div>
                                                    </div>

                                                    <!-- Solo por unidad (solo si ventas habilitado) -->
                                                    @if ($ventas_enabled)
                                                        <div
                                                            class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3">
                                                            <div>
                                                                <p class="fw-semibold mb-0">Vender solo por unidad</p>
                                                                <small class="text-muted">
                                                                    Oculta los campos de medida, cantidad y precio por
                                                                    mayor.
                                                                    Todas las ventas se realizan por unidad al precio
                                                                    menor.
                                                                </small>
                                                            </div>
                                                            <div class="form-check form-switch mb-0 ms-3">
                                                                <input class="form-check-input" type="checkbox"
                                                                    role="switch" wire:model="ventas_solo_unidad"
                                                                    wire:change="guardarModulos" id="ventasSoloUnidad"
                                                                    style="width: 3rem; height: 1.5rem;">
                                                            </div>
                                                        </div>
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <div>
                                                                <p class="fw-semibold mb-0">Empezar por unidad al
                                                                    agregar</p>
                                                                <small class="text-muted">
                                                                    Al agregar un producto al carrito inicia con 1
                                                                    unidad
                                                                    en vez de 1 entero (paquete).
                                                                </small>
                                                            </div>
                                                            <div class="form-check form-switch mb-0 ms-3">
                                                                <input class="form-check-input" type="checkbox"
                                                                    role="switch" wire:model="ventas_iniciar_unidad"
                                                                    wire:change="guardarModulos"
                                                                    id="ventasIniciarUnidad"
                                                                    style="width: 3rem; height: 1.5rem;">
                                                            </div>
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Módulo Compras & Stock + Inventario -->
                                        <div class="col-md-6">
                                            <div class="card border shadow-sm h-100">
                                                <div class="card-header bg-secondary text-white">
                                                    <h5 class="mb-0">
                                                        <i class="fa-solid fa-basket-shopping me-2"></i>
                                                        Módulo de Compras, Stock e Inventario
                                                    </h5>
                                                </div>
                                                <div class="card-body">
                                                    <!-- Habilitar compras -->
                                                    <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3">
                                                        <div>
                                                            <p class="fw-semibold mb-0">Habilitar compras y control de
                                                                stock</p>
                                                            <small class="text-muted">
                                                                Si está desactivado, el menú de Compras y Kardex
                                                                desaparece.
                                                                Las ventas no verificarán ni modificarán el stock de
                                                                productos.
                                                            </small>
                                                        </div>
                                                        <div class="form-check form-switch mb-0 ms-3">
                                                            <input class="form-check-input" type="checkbox"
                                                                role="switch" wire:model="compras_enabled"
                                                                wire:change="guardarModulos" id="comprasEnabled"
                                                                style="width: 3rem; height: 1.5rem;">
                                                        </div>
                                                    </div>
                                                    <!-- Items por inventario -->
                                                    <p class="fw-semibold mb-1">Items por inventario automático</p>
                                                    <small class="text-muted d-block mb-3">
                                                        Cantidad de productos a incluir al crear un inventario (los de
                                                        <em>fecha_control</em> más antigua primero).
                                                        Ingresa <strong>0</strong> para incluir todos los productos.
                                                    </small>
                                                    <div class="input-group">
                                                        <input type="number" class="form-control"
                                                            wire:model.blur="inventario_items"
                                                            wire:change="guardarModulos"
                                                            min="0" step="1" placeholder="0 = todos">
                                                        <span class="input-group-text">productos</span>
                                                    </div>
                                                    @error('inventario_items')
                                                        <div class="text-danger small mt-1">{{ $message }}</div>
                                                    @enderror
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Módulo Préstamos -->
                                        <div class="col-md-6">
                                            <div class="card border shadow-sm h-100">
                                                <div class="card-header bg-warning text-dark">
                                                    <h5 class="mb-0">
                                                        <i class="fa-solid fa-handshake me-2"></i>
                                                        Módulo de Préstamos
                                                    </h5>
                                                </div>
                                                <div class="card-body">
                                                    <!-- Habilitar módulo -->
                                                    <div
                                                        class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3">
                                                        <div>
                                                            <p class="fw-semibold mb-0">Habilitar módulo de préstamos
                                                            </p>
                                                            <small class="text-muted">Si está desactivado, la opción no
                                                                aparecerá en el menú ni en el header.</small>
                                                        </div>
                                                        <div class="form-check form-switch mb-0 ms-3">
                                                            <input class="form-check-input" type="checkbox"
                                                                role="switch" wire:model="prestamos_enabled"
                                                                wire:change="guardarModulos" id="prestamosEnabled"
                                                                style="width: 3rem; height: 1.5rem;">
                                                        </div>
                                                    </div>

                                                    <!-- Categoría de productos -->
                                                    <div>
                                                        <label class="form-label fw-semibold">Categoría de productos
                                                            para préstamos</label>
                                                        <select class="form-select"
                                                            wire:model="prestamos_categoria_id"
                                                            wire:change="guardarModulos">
                                                            <option value="">-- Todas las categorías --</option>
                                                            @foreach ($categorias as $cat)
                                                                <option value="{{ $cat->id }}">
                                                                    {{ $cat->nombre }}</option>
                                                            @endforeach
                                                        </select>
                                                        <small class="text-muted">Solo se mostrarán productos de esta
                                                            categoría al agregar ítems al préstamo.</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Módulo Hospedajes -->
                                        <div class="col-md-6">
                                            <div class="card border shadow-sm h-100">
                                                <div class="card-header bg-primary text-white">
                                                    <h5 class="mb-0">
                                                        <i class="fa-solid fa-hotel me-2"></i>
                                                        Módulo de Hospedajes
                                                    </h5>
                                                </div>
                                                <div class="card-body">
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <div>
                                                            <p class="fw-semibold mb-0">Habilitar módulo de hospedajes
                                                            </p>
                                                            <small class="text-muted">
                                                                Activa el control de habitaciones, check-in/check-out y
                                                                panel visual de estado de habitaciones.
                                                                <br>Ideal para hoteles, hospedajes y alojamientos.
                                                            </small>
                                                        </div>
                                                        <div class="form-check form-switch mb-0 ms-3">
                                                            <input class="form-check-input" type="checkbox"
                                                                role="switch" wire:model="hospedajes_enabled"
                                                                wire:change="guardarModulos" id="hospedajesEnabled"
                                                                style="width: 3rem; height: 1.5rem;">
                                                        </div>
                                                    </div>

                                                    @if ($hospedajes_enabled)
                                                        <div class="mt-3 pt-3 border-top">
                                                            <p class="small text-muted mb-2"><i
                                                                    class="fa-solid fa-circle-info me-1"></i>Módulo
                                                                habilitado. Accede desde el menú lateral:</p>
                                                            <div class="d-flex flex-wrap gap-2">
                                                                <a href="{{ route('habitaciones') }}"
                                                                    class="btn btn-sm btn-outline-primary">
                                                                    <i class="fa-solid fa-door-open me-1"></i>Panel de
                                                                    Habitaciones
                                                                </a>
                                                                <a href="{{ route('hospedajes') }}"
                                                                    class="btn btn-sm btn-outline-secondary">
                                                                    <i
                                                                        class="fa-solid fa-clipboard-list me-1"></i>Historial
                                                                </a>
                                                                <a href="{{ route('tipos-habitacion') }}"
                                                                    class="btn btn-sm btn-outline-secondary">
                                                                    <i class="fa-solid fa-layer-group me-1"></i>Tipos y
                                                                    Tarifas
                                                                </a>
                                                            </div>
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>

                                    </div>

                                    <!-- Zona de peligro: Resetear tenant -->
                                    <div class="row mt-4">
                                        <div class="col-12">
                                            <div class="card border border-danger shadow-sm">
                                                <div class="card-header bg-danger text-white">
                                                    <h5 class="mb-0">
                                                        <i class="fa-solid fa-triangle-exclamation me-2"></i>
                                                        Zona de Peligro
                                                    </h5>
                                                </div>
                                                <div class="card-body">
                                                    <div
                                                        class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                                                        <div>
                                                            <p class="fw-semibold mb-1 text-danger">Resetear todos los
                                                                datos de movimiento</p>
                                                            <small class="text-muted">
                                                                Elimina permanentemente todas las ventas, compras,
                                                                préstamos, hospedajes,
                                                                inventarios, movimientos y kardex de este tenant. Los
                                                                productos, categorías, clientes
                                                                y configuración <strong>no</strong> se eliminan.
                                                                <br><strong class="text-danger">Esta acción no se puede
                                                                    deshacer.</strong>
                                                            </small>
                                                        </div>
                                                        <button type="button" class="btn btn-danger"
                                                            onclick="confirmarResetTenant()">
                                                            <i class="fa-solid fa-trash-can me-1"></i>
                                                            Resetear Datos
                                                        </button>
                                                    </div>

                                                    <hr class="my-3">

                                                    <div
                                                        class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                                                        <div>
                                                            <p class="fw-semibold mb-1 text-danger">Resetear stock de
                                                                productos</p>
                                                            <small class="text-muted">
                                                                Pone en <strong>0</strong> el stock de todos los
                                                                productos de este tenant.
                                                                Útil para empezar un conteo desde cero sin borrar el
                                                                historial de movimientos.
                                                                <br><strong class="text-danger">Esta acción no se puede
                                                                    deshacer.</strong>
                                                            </small>
                                                        </div>
                                                        <button type="button" class="btn btn-danger"
                                                            onclick="confirmarResetStock()">
                                                            <i class="fa-solid fa-boxes-stacked me-1"></i>
                                                            Resetear Stock
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                </div>
                            @endif

                            <!-- Tab Importación -->
                            @if ($activeTab === 'importacion')
                                <div class="tab-pane fade show active">
                                    <div class="alert alert-warning mb-4">
                                        <i class="fa-solid fa-exclamation-triangle me-2"></i>
                                        <strong>Atención:</strong> La importación de datos reemplazará información
                                        existente. Asegúrate de tener un respaldo antes de importar.
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="card border shadow-sm">
                                                <div class="card-header bg-dark text-white">
                                                    <h5 class="mb-0">
                                                        <i class="fa-solid fa-file-import me-2"></i>
                                                        Configuración de Importación
                                                    </h5>
                                                </div>
                                                <div class="card-body">
                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Formato de Archivo
                                                            Preferido</label>
                                                        <select class="form-select" wire:model="formato_importacion"
                                                            wire:change="guardarImportacion">
                                                            <option value="excel">Excel (.xlsx, .xls)</option>
                                                            <option value="csv">CSV (.csv)</option>
                                                            <option value="json">JSON (.json)</option>
                                                        </select>
                                                        @error('formato_importacion')
                                                            <span class="text-danger small">{{ $message }}</span>
                                                        @enderror
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="card border shadow-sm">
                                                <div class="card-header bg-secondary text-white">
                                                    <h5 class="mb-0">
                                                        <i class="fa-solid fa-upload me-2"></i>
                                                        Importar Datos
                                                    </h5>
                                                </div>
                                                <div class="card-body">
                                                    <p class="text-muted mb-3">
                                                        Selecciona el tipo de datos a importar:
                                                    </p>
                                                    <div class="d-grid gap-2">
                                                        <button class="btn btn-outline-primary" disabled>
                                                            <i class="fa-solid fa-boxes-stacked me-2"></i>
                                                            Importar Productos (Próximamente)
                                                        </button>
                                                        <button class="btn btn-outline-primary" disabled>
                                                            <i class="fa-solid fa-users me-2"></i>
                                                            Importar Clientes (Próximamente)
                                                        </button>
                                                        <button class="btn btn-outline-primary" disabled>
                                                            <i class="fa-solid fa-layer-group me-2"></i>
                                                            Importar Categorías (Próximamente)
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @script
        <script>
            $wire.$watch('activeTab', value => {
                document.cookie =
                    `config_active_tab=${encodeURIComponent(value)}; path=/; max-age=31536000; SameSite=Lax`;
            });

            $wire.on('recargar-pagina', () => {
                setTimeout(() => window.location.reload(), 500);
            });

            window.confirmarResetTenant = function() {
                Swal.fire({
                    title: '¿Resetear todos los datos?',
                    html: 'Esta acción eliminará permanentemente todas las <strong>ventas, compras, préstamos, hospedajes, inventarios, movimientos y kardex</strong>.<br><br>Los productos, categorías, clientes y configuración <strong>no</strong> se eliminarán.<br><br><span class="text-danger fw-bold">Esta acción no se puede deshacer.</span>',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Sí, resetear todo',
                    cancelButtonText: 'Cancelar',
                    reverseButtons: true,
                }).then((result) => {
                    if (result.isConfirmed) {
                        Swal.fire({
                            title: 'Borrando todos los datos...',
                            html: '<i class="fa-solid fa-spinner fa-spin fa-2x"></i>',
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                            showConfirmButton: false,
                        });
                        $wire.resetearTenant();
                    }
                });
            };

            $wire.on('datos-reseteados', () => {
                Swal.fire({
                    title: '¡Listo!',
                    text: 'Todos los datos han sido eliminados correctamente.',
                    icon: 'success',
                    confirmButtonColor: '#28a745',
                    confirmButtonText: 'Aceptar',
                });
            });

            window.confirmarResetStock = function() {
                Swal.fire({
                    title: '¿Resetear el stock?',
                    html: 'Esta acción pondrá en <strong>0</strong> el stock de todos los productos.<br><br>El historial de ventas, compras y kardex <strong>no</strong> se eliminará.<br><br><span class="text-danger fw-bold">Esta acción no se puede deshacer.</span>',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Sí, resetear stock',
                    cancelButtonText: 'Cancelar',
                    reverseButtons: true,
                }).then((result) => {
                    if (result.isConfirmed) {
                        Swal.fire({
                            title: 'Reseteando stock...',
                            html: '<i class="fa-solid fa-spinner fa-spin fa-2x"></i>',
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                            showConfirmButton: false,
                        });
                        $wire.resetearStock();
                    }
                });
            };

            $wire.on('stock-reseteado', () => {
                Swal.fire({
                    title: '¡Listo!',
                    text: 'El stock de todos los productos ha sido puesto en 0.',
                    icon: 'success',
                    confirmButtonColor: '#28a745',
                    confirmButtonText: 'Aceptar',
                });
            });
        </script>
    @endscript


</div>