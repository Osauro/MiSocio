@php
    $currentTenant = currentTenant();
    $tenantColor = getThemeColor();
    $routeName = request()->route()?->getName() ?? '';

    $searchableRoutes = [
        'ventas' => 'Buscar venta, cliente, producto...',
        'compras' => 'Buscar compra, proveedor, producto...',
        'prestamos' => 'Buscar préstamo, folio, cliente...',
        'productos' => 'Buscar producto, código, etiqueta...',
        'clientes' => 'Buscar cliente por nombre o celular...',
        'categorias' => 'Buscar categoría...',
        'usuarios' => 'Buscar usuario por nombre o celular...',
        'movimientos' => 'Buscar movimiento o usuario...',
        'kardex' => 'Buscar producto o código en kardex...',
        'hospedajes' => 'Buscar hospedaje, folio o cliente...',
        'venta' => 'Buscar o escanear producto para agregar...',
        'compra' => 'Buscar o escanear producto para comprar...',
        'prestamo' => 'Buscar producto para prestar...',
    ];

    $showGlobalSearch = array_key_exists($routeName, $searchableRoutes);
    $searchPlaceholder = $searchableRoutes[$routeName] ?? 'Buscar...';

    // Fechas integradas solo en vistas con filtro de rango (en Préstamos se oculta como en FADI)
    $dateFilterRoutes = ['ventas', 'compras', 'movimientos', 'kardex'];
    $showDateFilter = in_array($routeName, $dateFilterRoutes, true);

    $defaultDesde = '';
    $defaultHasta = '';
    $defaultPreset = '';
    if ($routeName === 'ventas') {
        $defaultDesde = now()->format('Y-m-d');
        $defaultHasta = now()->format('Y-m-d');
        $defaultPreset = 'hoy';
    } elseif ($routeName === 'compras') {
        $defaultDesde = now()->startOfMonth()->format('Y-m-d');
        $defaultHasta = now()->endOfMonth()->format('Y-m-d');
        $defaultPreset = 'mes';
    }
@endphp

<header class="ms-topbar {{ $showGlobalSearch ? 'has-search' : 'no-search' }}">
    {{-- Izquierda: Botón Menú Móvil (oculto en móvil al usar bottom-nav) + Marca + Selector de Tienda + Landlord --}}
    <div class="ms-topbar-left">
        <a href="{{ canManageTenant() ? route('dashboard') : (ventasHabilitados() ? route('ventas') : route('habitaciones')) }}"
           class="ms-brand-badge">
            <img src="{{ asset('assets/images/icon-192.png') }}" class="ms-brand-logo" alt="MiSocio">
            <div class="ms-brand-text d-flex flex-column">
                <span class="ms-brand-name">{{ $currentTenant?->name ?? 'MiSocio' }}</span>
                <span class="ms-live-pill" id="ms-online-pill" title="Estado de conexión">
                    <span class="ms-pulse-dot" id="ms-online-dot"></span>
                    <span id="ms-online-text">EN LÍNEA</span>
                </span>
            </div>
        </a>

        <button type="button"
                class="ms-tenant-pill-btn"
                onclick="Livewire.dispatch('openTenantSelector')"
                title="Cambiar tienda (Actual: {{ $currentTenant?->name ?? 'MiSocio' }})">
            <span class="ms-tenant-pill-dot"><i class="fa-solid fa-store"></i></span>
            <span class="ms-tenant-pill-name text-truncate">{{ $currentTenant?->name ?? 'Tienda' }}</span>
            <i class="fa-solid fa-chevron-down d-none d-md-inline" style="font-size: 0.62rem; opacity: 0.7;"></i>
        </button>

        @if(Auth::user()->isSuperAdmin())
            <a href="{{ route('admin.dashboard') }}"
               class="ms-crown-btn d-none d-sm-inline-flex"
               title="Ir a Panel Landlord (Super Admin)">
                <i class="fa-solid fa-crown"></i>
            </a>
        @endif
    </div>

    {{-- Centro: Buscador Global sincronizado + Filtro de Fechas Popover --}}
    @if($showGlobalSearch)
    <div class="ms-topbar-center"
         x-data="{
             query: '',
             debounceTimer: null,
             showDates: false,
             desde: '{{ $defaultDesde }}',
             hasta: '{{ $defaultHasta }}',
             tempDesde: '{{ $defaultDesde }}',
             tempHasta: '{{ $defaultHasta }}',
             preset: '{{ $defaultPreset }}',
             hasDateFilter: {{ ($defaultDesde && $defaultHasta) ? 'true' : 'false' }},

             get dateLabel() {
                 if (!this.desde && !this.hasta) return 'Todo';
                 if (this.preset === 'hoy') return 'Hoy';
                 if (this.preset === 'ayer') return 'Ayer';
                 if (this.preset === 'semana') return 'Semana';
                 if (this.preset === 'mes') return 'Este Mes';
                 if (this.preset === 'mes_ant') return 'Mes Ant.';
                 if (this.preset === 'anio') return 'Este Año';
                 const f = (d) => d ? d.slice(5).split('-').reverse().join('/') : '';
                 return this.desde === this.hasta ? f(this.desde) : `${f(this.desde)} - ${f(this.hasta)}`;
             },

             init() {
                 const applyDates = (p) => {
                     this.desde = p?.desde || '';
                     this.hasta = p?.hasta || '';
                     this.tempDesde = this.desde;
                     this.tempHasta = this.hasta;
                     this.hasDateFilter = Boolean(this.desde && this.hasta);
                     if (!this.hasDateFilter) this.preset = 'todo';
                 };
                 window.addEventListener('sync-global-dates', (e) => {
                     applyDates(Array.isArray(e.detail) ? (e.detail[0] || {}) : (e.detail || {}));
                 });
                 window.addEventListener('clear-global-search', () => {
                     this.query = '';
                 });
                 const bindLivewire = () => {
                     if (!window.Livewire) return;
                     Livewire.on('sync-global-dates', (data) => {
                         applyDates(Array.isArray(data) ? (data[0] || {}) : (data || {}));
                     });
                     Livewire.on('clear-global-search', () => {
                         this.query = '';
                     });
                 };
                 if (window.Livewire) {
                     bindLivewire();
                 } else {
                     document.addEventListener('livewire:init', bindLivewire, { once: true });
                 }
             },

             onSearchInput() {
                 clearTimeout(this.debounceTimer);
                 const val = this.query;
                 if (val.length > 0) {
                     window.dispatchEvent(new CustomEvent('hide-mobile-cart'));
                 }
                 this.debounceTimer = setTimeout(() => {
                     if (window.Livewire) {
                         Livewire.dispatch('global-search', { query: val });
                     }
                 }, 200);
             },

             onSearchEnter() {
                 clearTimeout(this.debounceTimer);
                 const val = this.query;
                 if (val.length > 0) {
                     window.dispatchEvent(new CustomEvent('hide-mobile-cart'));
                 }
                 if (window.Livewire) {
                     Livewire.dispatch('global-search', { query: val });
                 }
             },

             clearSearch() {
                 this.query = '';
                 if (window.Livewire) {
                     Livewire.dispatch('global-search', { query: '' });
                 }
                 this.$nextTick(() => document.getElementById('buscar')?.focus());
             },

             fmtDate(d) {
                 const y = d.getFullYear();
                 const m = String(d.getMonth() + 1).padStart(2, '0');
                 const day = String(d.getDate()).padStart(2, '0');
                 return `${y}-${m}-${day}`;
             },

             applyPreset(code) {
                 const now = new Date();
                 let d1 = '', d2 = '';
                 if (code === 'hoy') {
                     d1 = d2 = this.fmtDate(now);
                 } else if (code === 'ayer') {
                     const y = new Date(now); y.setDate(now.getDate() - 1);
                     d1 = d2 = this.fmtDate(y);
                 } else if (code === 'semana') {
                     const s = new Date(now);
                     const day = s.getDay() || 7;
                     s.setDate(now.getDate() - (day - 1));
                     d1 = this.fmtDate(s);
                     d2 = this.fmtDate(now);
                 } else if (code === 'mes') {
                     d1 = this.fmtDate(new Date(now.getFullYear(), now.getMonth(), 1));
                     d2 = this.fmtDate(new Date(now.getFullYear(), now.getMonth() + 1, 0));
                 } else if (code === 'mes_ant') {
                     d1 = this.fmtDate(new Date(now.getFullYear(), now.getMonth() - 1, 1));
                     d2 = this.fmtDate(new Date(now.getFullYear(), now.getMonth(), 0));
                 } else if (code === 'anio') {
                     d1 = this.fmtDate(new Date(now.getFullYear(), 0, 1));
                     d2 = this.fmtDate(now);
                 } else {
                     d1 = ''; d2 = '';
                 }
                 this.preset = code;
                 this.desde = d1;
                 this.hasta = d2;
                 this.tempDesde = d1;
                 this.tempHasta = d2;
                 this.hasDateFilter = Boolean(d1 && d2);
                 this.showDates = false;
                 if (window.Livewire) {
                     Livewire.dispatch('global-date-filter', { desde: d1 || null, hasta: d2 || null });
                 }
             },

             applyCustomDates() {
                 const d1 = this.tempDesde || '';
                 const d2 = this.tempHasta || d1;
                 this.preset = 'custom';
                 this.desde = d1;
                 this.hasta = d2;
                 this.tempHasta = d2;
                 this.hasDateFilter = Boolean(d1 && d2);
                 this.showDates = false;
                 if (window.Livewire) {
                     Livewire.dispatch('global-date-filter', { desde: d1 || null, hasta: d2 || null });
                 }
             }
         }"
         @click.outside="showDates = false">

        <div class="ms-topbar-search-box">
            <i class="fa-solid fa-magnifying-glass ms-topbar-search-icon"></i>
            <input type="text"
                   id="buscar"
                   class="ms-topbar-search-field"
                   placeholder="{{ $searchPlaceholder }}"
                   x-model="query"
                   @input="onSearchInput()"
                   @focus="if (query.length > 0) window.dispatchEvent(new CustomEvent('hide-mobile-cart'))"
                   @keydown.enter.prevent="onSearchEnter()"
                   @keydown.escape="if (query) { clearSearch(); } else { $el.blur(); }"
                   @if(in_array($routeName, ['venta', 'compra', 'prestamo'], true))
                   x-init="$nextTick(() => { if (window.innerWidth >= 992 && !document.documentElement.classList.contains('ms-forced-portrait')) { $el.focus(); } })"
                   @endif
                   autocomplete="off">

            <button type="button"
                    class="ms-topbar-search-clear"
                    x-show="query.length > 0"
                    x-cloak
                    @click="clearSearch()"
                    title="Limpiar búsqueda">
                <i class="fa-solid fa-xmark"></i>
            </button>

            @if($showDateFilter)
            <button type="button"
                    class="ms-topbar-date-btn"
                    :class="{ 'has-filter': hasDateFilter, 'open': showDates }"
                    @click="showDates = !showDates"
                    title="Filtrar por fechas">
                <span class="ms-date-active-dot" x-show="hasDateFilter" x-cloak></span>
                <i class="fa-regular fa-calendar"></i>
                <span class="ms-topbar-date-label" x-text="dateLabel"></span>
                <i class="fa-solid fa-chevron-down" style="font-size: 0.55rem;"></i>
            </button>
            @endif
        </div>

        @if($showDateFilter)
        <div class="ms-date-popover" x-show="showDates" x-cloak x-transition>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="fw-bold small"><i class="fa-regular fa-calendar-days me-1 text-primary"></i>Filtro de Fechas</span>
                <button type="button" class="btn btn-sm btn-link text-muted p-0" @click="showDates = false">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="d-flex flex-wrap gap-1 mb-3">
                <button type="button" class="ms-preset-chip" :class="{ 'active': preset === 'hoy' }" @click="applyPreset('hoy')">Hoy</button>
                <button type="button" class="ms-preset-chip" :class="{ 'active': preset === 'ayer' }" @click="applyPreset('ayer')">Ayer</button>
                <button type="button" class="ms-preset-chip" :class="{ 'active': preset === 'semana' }" @click="applyPreset('semana')">Esta Semana</button>
                <button type="button" class="ms-preset-chip" :class="{ 'active': preset === 'mes' }" @click="applyPreset('mes')">Este Mes</button>
                <button type="button" class="ms-preset-chip" :class="{ 'active': preset === 'mes_ant' }" @click="applyPreset('mes_ant')">Mes Anterior</button>
                <button type="button" class="ms-preset-chip" :class="{ 'active': preset === 'anio' }" @click="applyPreset('anio')">Este Año</button>
                <button type="button" class="ms-preset-chip" :class="{ 'active': preset === 'todo' || !hasDateFilter }" @click="applyPreset('todo')">Todo</button>
            </div>

            <div class="row g-2 mb-2">
                <div class="col-6">
                    <label class="form-label small text-muted mb-1">Desde</label>
                    <input type="date" class="form-control form-control-sm" x-model="tempDesde">
                </div>
                <div class="col-6">
                    <label class="form-label small text-muted mb-1">Hasta</label>
                    <input type="date" class="form-control form-control-sm" x-model="tempHasta">
                </div>
            </div>

            <div class="d-flex gap-2 mt-2">
                <button type="button" class="btn btn-sm btn-outline-secondary flex-fill" @click="applyPreset('todo')">
                    Limpiar
                </button>
                <button type="button" class="btn btn-sm btn-primary flex-fill" @click="applyCustomDates()">
                    <i class="fa-solid fa-check me-1"></i>Aplicar
                </button>
            </div>
        </div>
        @endif
    </div>
    @else
    <div class="ms-topbar-center d-none d-md-flex align-items-center"></div>
    @endif

    {{-- Derecha: Carritos / Módulos rápidos + Menú Usuario con Zoom, Tema, Orientación, Alertas --}}
    <div class="ms-topbar-right">
        @if(ventasHabilitados())
            @livewire('venta-cart')
        @endif

        @if(comprasHabilitados())
            @livewire('compra-cart')
        @endif

        @if(prestamosHabilitados())
            @livewire('prestamo-cart')
        @endif

        @if(comprasHabilitados())
            <a href="{{ route('inventarios') }}"
               class="ms-nav-icon-btn d-none d-md-inline-flex {{ request()->routeIs('inventarios', 'inventario') ? 'active' : '' }}"
               title="Inventarios">
                <i class="fa-solid fa-boxes-stacked"></i>
            </a>
            <a href="{{ route('movimientos') }}"
               class="ms-nav-icon-btn d-none d-md-inline-flex {{ request()->routeIs('movimientos') ? 'active' : '' }}"
               title="Movimientos de Caja">
                <i class="fa-solid fa-arrows-up-down"></i>
            </a>
        @endif

        @if(hospedajesHabilitados() && canManageTenant())
            <a href="{{ route('habitaciones') }}"
               class="ms-nav-icon-btn d-none d-sm-inline-flex {{ request()->routeIs('habitaciones', 'hospedajes') ? 'active' : '' }}"
               title="Habitaciones">
                <i class="fa-solid fa-bed"></i>
            </a>
        @endif

        {{-- Dropdown de Usuario (Bootstrap 5) --}}
        <div class="dropdown">
            <button type="button"
                    class="ms-user-pill dropdown-toggle"
                    data-bs-toggle="dropdown"
                    data-bs-auto-close="outside"
                    aria-expanded="false"
                    title="Opciones de cuenta e interfaz">
                <img id="headerAvatar" src="{{ Auth::user()->photo_url }}" alt="{{ Auth::user()->name }}" class="ms-user-avatar">
                <span class="ms-user-name d-none d-md-inline">{{ Auth::user()->name }}</span>
                <i class="fa-solid fa-chevron-down d-none d-md-inline" style="font-size: 0.62rem; opacity: 0.7;"></i>
            </button>

            <div class="dropdown-menu dropdown-menu-end p-2 shadow-lg" style="width: 280px; max-width: 92vw;">
                <div class="px-2 py-2 mb-1 rounded" style="background: var(--ms-surface-elevated); border: 1px solid var(--ms-card-border);">
                    <div class="d-flex align-items-center gap-2">
                        <img src="{{ Auth::user()->photo_url }}" alt="" style="width: 36px; height: 36px; border-radius: 50%; object-fit: cover; border: 2px solid var(--ms-primary);">
                        <div class="min-w-0">
                            <div class="fw-bold small text-truncate">{{ Auth::user()->name }}</div>
                            <div class="text-muted" style="font-size: 0.7rem;">
                                {{ canManageTenant() ? 'Administrador' : 'Operador' }} · {{ $currentTenant?->name ?? 'MiSocio' }}
                            </div>
                        </div>
                    </div>
                </div>

                <button type="button" class="dropdown-item d-flex align-items-center gap-2 py-2"
                        onclick="msCloseUserDropdown(this); Livewire.dispatch('togglePerfilSidebar')">
                    <i class="fa-solid fa-user-pen fa-fw text-primary"></i>
                    <span>Mi Perfil</span>
                </button>

                <button type="button" class="dropdown-item d-flex align-items-center gap-2 py-2"
                        onclick="msCloseUserDropdown(this); Livewire.dispatch('openTenantSelector')">
                    <i class="fa-solid fa-store fa-fw text-primary"></i>
                    <span>Cambiar Tienda</span>
                </button>

                @if(Auth::user()->isSuperAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="dropdown-item d-flex align-items-center gap-2 py-2">
                        <i class="fa-solid fa-crown fa-fw text-warning"></i>
                        <span>Panel Landlord</span>
                    </a>
                @endif

                <div class="dropdown-divider my-1"></div>

                {{-- Tema Claro / Oscuro --}}
                <button type="button" class="dropdown-item d-flex align-items-center justify-content-between py-2"
                        onclick="toggleMisocioTheme()">
                    <span>
                        <i class="fa-solid fa-moon fa-fw me-2" data-ms-theme-icon></i>
                        <span data-ms-theme-label>Modo Oscuro</span>
                    </span>
                    <span class="badge rounded-pill" style="background: var(--ms-primary-soft); color: var(--ms-primary);">Color Tenant</span>
                </button>

                {{-- Notificaciones Windows/Android --}}
                <button type="button" class="dropdown-item d-flex align-items-center justify-content-between py-2"
                        onclick="misocioActivarNotificaciones()">
                    <span>
                        <i class="fa-solid fa-bell fa-fw text-warning me-2"></i>
                        <span data-ms-notif-status>Activar alertas</span>
                    </span>
                    <span class="badge rounded-pill bg-secondary" data-ms-notif-badge>!</span>
                </button>

                {{-- Atajos de Teclado --}}
                <button type="button" class="dropdown-item d-flex align-items-center justify-content-between py-2"
                        data-bs-toggle="modal" data-bs-target="#modalShortcutsHelp">
                    <span><i class="fa-solid fa-keyboard fa-fw text-info me-2"></i>Atajos de Teclado</span>
                    <span class="ms-kbd">?</span>
                </button>

                <div class="dropdown-divider my-1"></div>

                {{-- Control de Zoom (80% - 200%) --}}
                <div class="px-2 py-1">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <small class="fw-bold text-muted"><i class="fa-solid fa-magnifying-glass-plus me-1 text-primary"></i>Zoom Interfaz</small>
                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-bold text-primary"
                                onclick="misocioResetUiScale()" title="Restablecer a 100%" data-ms-zoom-value>100%</button>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" onclick="misocioAjustarEscalaDelta(-5)">-</button>
                        <input type="range" class="form-range ms-zoom-range flex-grow-1" min="80" max="200" step="5" value="100"
                               data-ms-zoom-slider oninput="misocioSetUiScale(this.value)">
                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" onclick="misocioAjustarEscalaDelta(5)">+</button>
                    </div>
                </div>

                {{-- Orientación Adaptativa --}}
                <div class="px-2 py-1 mt-1">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <small class="fw-bold text-muted"><i class="fa-solid fa-mobile-screen me-1 text-primary"></i>Vista</small>
                        <small class="text-muted" style="font-size: 0.68rem;" data-ms-orient-label>Automática</small>
                    </div>
                    <div class="btn-group btn-group-sm w-100" role="group">
                        <button type="button" class="btn btn-outline-secondary" data-ms-orient-btn="auto" onclick="misocioSetForcedOrientation('auto')">Auto</button>
                        <button type="button" class="btn btn-outline-secondary" data-ms-orient-btn="portrait" onclick="misocioSetForcedOrientation('portrait')">Retrato</button>
                        <button type="button" class="btn btn-outline-secondary" data-ms-orient-btn="landscape" onclick="misocioSetForcedOrientation('landscape')">Paisaje</button>
                    </div>
                </div>

                {{-- Toggle Swipe --}}
                <div class="px-2 py-2 d-flex align-items-center justify-content-between">
                    <small class="fw-semibold text-muted" data-ms-swipe-label>Gestos Swipe: Activos</small>
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" checked data-ms-swipe-toggle
                               onchange="misocioToggleSwipe(this.checked)">
                    </div>
                </div>

                <div class="dropdown-divider my-1"></div>

                <button type="button" class="dropdown-item text-danger d-flex align-items-center justify-content-between py-2 fw-bold"
                        onclick="window.misocioConfirm({ title: '¿Cerrar sesión?', text: 'Saldrás de tu cuenta actual en MiSocio.', confirmButtonText: 'Sí, salir' }, () => document.getElementById('ms-logout-form').submit())">
                    <span><i class="fa-solid fa-power-off fa-fw me-2"></i>Cerrar Sesión</span>
                    <span class="ms-kbd">F10</span>
                </button>
            </div>
        </div>
    </div>
</header>

<script>
    function msCloseUserDropdown(triggerEl) {
        try {
            if (triggerEl && typeof triggerEl.blur === 'function') triggerEl.blur();
            const toggle = document.querySelector('.ms-user-pill[data-bs-toggle="dropdown"]');
            if (toggle && window.bootstrap && window.bootstrap.Dropdown) {
                const inst = window.bootstrap.Dropdown.getInstance(toggle);
                if (inst) inst.hide();
            }
        } catch (e) {}
    }

    function msToggleMobileSidebar(forceClose = false) {
        const sidebar = document.getElementById('ms-sidebar');
        const backdrop = document.getElementById('ms-sidebar-backdrop');
        if (!sidebar || !backdrop) return;
        const willOpen = forceClose ? false : !sidebar.classList.contains('mobile-open');
        sidebar.classList.toggle('mobile-open', willOpen);
        backdrop.classList.toggle('show', willOpen);
    }

    document.addEventListener('livewire:init', () => {
        Livewire.on('avatarUpdated', (data) => {
            const payload = Array.isArray(data) ? data[0] : data;
            const avatarImg = document.getElementById('headerAvatar');
            if (avatarImg && payload?.url) {
                avatarImg.src = payload.url + '?t=' + Date.now();
            }
        });
    });

    (function () {
        function syncOnlineIndicator() {
            const online = navigator.onLine !== false;
            const text = document.getElementById('ms-online-text');
            const dot = document.getElementById('ms-online-dot');
            const pill = document.getElementById('ms-online-pill');
            if (text) text.textContent = online ? 'EN LÍNEA' : 'SIN RED';
            if (dot) dot.style.background = online ? 'var(--ms-success)' : 'var(--ms-danger)';
            if (pill) {
                pill.style.color = online ? 'var(--ms-success)' : 'var(--ms-danger)';
                pill.style.background = online ? 'var(--ms-success-bg)' : 'var(--ms-danger-bg)';
                pill.style.borderColor = online ? 'var(--ms-success-border)' : 'var(--ms-danger-border)';
            }
        }
        window.addEventListener('online', syncOnlineIndicator);
        window.addEventListener('offline', syncOnlineIndicator);
        document.addEventListener('DOMContentLoaded', syncOnlineIndicator);
    })();
</script>
