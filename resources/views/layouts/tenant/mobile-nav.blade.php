@php
    $isTransactionActive = request()->routeIs('venta', 'compra', 'prestamo', 'inventario');
    $currentTenant = currentTenant();
@endphp

@if(!$isTransactionActive)
<nav class="ms-mobile-nav" aria-label="Navegación móvil">
    {{-- Botón 1: Ventas o Habitaciones --}}
    @if(ventasHabilitados())
        <a href="{{ route('ventas') }}" class="ms-nav-item {{ request()->routeIs('ventas') ? 'active' : '' }}">
            <i class="fa-solid fa-cash-register"></i>
            <span>Ventas</span>
        </a>
    @elseif(hospedajesHabilitados() && canManageTenant())
        <a href="{{ route('habitaciones') }}" class="ms-nav-item {{ request()->routeIs('habitaciones') ? 'active' : '' }}">
            <i class="fa-solid fa-bed"></i>
            <span>Habitac.</span>
        </a>
    @else
        <a href="{{ route('movimientos') }}" class="ms-nav-item {{ request()->routeIs('movimientos') ? 'active' : '' }}">
            <i class="fa-solid fa-file-invoice-dollar"></i>
            <span>Caja</span>
        </a>
    @endif

    {{-- Botón 2: Compras o Productos --}}
    @if(comprasHabilitados())
        <a href="{{ route('compras') }}" class="ms-nav-item {{ request()->routeIs('compras') ? 'active' : '' }}">
            <i class="fa-solid fa-basket-shopping"></i>
            <span>Compras</span>
        </a>
    @elseif(canManageTenant() && ventasHabilitados())
        <a href="{{ route('productos') }}" class="ms-nav-item {{ request()->routeIs('productos') ? 'active' : '' }}">
            <i class="fa-solid fa-box"></i>
            <span>Productos</span>
        </a>
    @elseif(hospedajesHabilitados() && canManageTenant())
        <a href="{{ route('hospedajes') }}" class="ms-nav-item {{ request()->routeIs('hospedajes') ? 'active' : '' }}">
            <i class="fa-solid fa-book"></i>
            <span>Historial</span>
        </a>
    @else
        <a href="{{ route('movimientos') }}" class="ms-nav-item {{ request()->routeIs('movimientos') ? 'active' : '' }}">
            <i class="fa-solid fa-arrows-up-down"></i>
            <span>Movim.</span>
        </a>
    @endif

    {{-- Botón 3 (FAB Central +): Acción Principal Rápida --}}
    @if(ventasHabilitados())
        <a href="{{ route('ventas.crear') }}" class="ms-nav-item" title="Nueva Venta">
            <div class="ms-nav-center-btn">
                <i class="fa-solid fa-plus"></i>
            </div>
            <span style="margin-top: -8px;">Venta</span>
        </a>
    @elseif(hospedajesHabilitados() && canManageTenant())
        <a href="{{ route('habitaciones') }}" class="ms-nav-item" title="Habitaciones">
            <div class="ms-nav-center-btn">
                <i class="fa-solid fa-bed"></i>
            </div>
            <span style="margin-top: -8px;">Check-in</span>
        </a>
    @else
        <a href="{{ route('movimientos') }}" class="ms-nav-item" title="Movimientos">
            <div class="ms-nav-center-btn">
                <i class="fa-solid fa-plus"></i>
            </div>
            <span style="margin-top: -8px;">Nuevo</span>
        </a>
    @endif

    {{-- Botón 4: Préstamos o Movimientos / Productos --}}
    @if(prestamosHabilitados() && canManageTenant())
        <a href="{{ route('prestamos') }}" class="ms-nav-item {{ request()->routeIs('prestamos') ? 'active' : '' }}">
            <i class="fa-solid fa-handshake"></i>
            <span>Préstamos</span>
        </a>
    @elseif(canManageTenant() && (ventasHabilitados() || comprasHabilitados()))
        <a href="{{ route('productos') }}" class="ms-nav-item {{ request()->routeIs('productos') ? 'active' : '' }}">
            <i class="fa-solid fa-box"></i>
            <span>Productos</span>
        </a>
    @else
        <a href="{{ route('movimientos') }}" class="ms-nav-item {{ request()->routeIs('movimientos') ? 'active' : '' }}">
            <i class="fa-solid fa-file-invoice-dollar"></i>
            <span>Movim.</span>
        </a>
    @endif

    {{-- Botón 5: Menú Completo Modal --}}
    <button type="button" class="ms-nav-item" data-bs-toggle="modal" data-bs-target="#modalMobileMenu">
        <i class="fa-solid fa-bars"></i>
        <span>Menú</span>
    </button>
</nav>
@endif

{{-- Modal Menú Completo Móvil (estilo FADI Bottom-Sheet + Tiles) --}}
<div class="modal fade" id="modalMobileMenu" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable mx-auto" style="max-width: 440px;">
        <div class="modal-content">
            <div class="modal-header py-2 px-3 d-flex align-items-center justify-content-between gap-2"
                 style="background: var(--ms-surface-elevated);">
                <button type="button"
                        class="btn btn-link p-0 text-decoration-none d-flex align-items-center gap-2 text-start min-w-0 flex-grow-1"
                        data-bs-dismiss="modal"
                        onclick="this.blur(); Livewire.dispatch('togglePerfilSidebar')">
                    <img src="{{ Auth::user()->photo_url }}" alt="{{ Auth::user()->name }}"
                         style="width: 38px; height: 38px; border-radius: 50%; object-fit: cover; border: 2px solid var(--ms-primary); flex-shrink: 0;">
                    <div class="min-w-0">
                        <div class="fw-bold small text-truncate" style="color: var(--ms-text-main);">{{ Auth::user()->name }}</div>
                        <div class="text-muted text-truncate" style="font-size: 0.7rem;">
                            {{ canManageTenant() ? 'Administrador' : 'Operador' }} · {{ $currentTenant?->name ?? 'MiSocio' }}
                        </div>
                    </div>
                </button>

                <div class="d-flex align-items-center gap-1 flex-shrink-0 ms-modal-header-actions">
                    <button type="button" class="ms-modal-icon-btn" onclick="misocioToggleForcedOrientation()" title="Cambiar orientación">
                        <i class="fa-solid fa-arrows-rotate"></i>
                    </button>
                    <button type="button" class="ms-modal-icon-btn" onclick="misocioActivarNotificaciones()" title="Alertas pendientes">
                        <i class="fa-solid fa-bell text-warning"></i>
                    </button>
                    <button type="button" class="ms-modal-icon-btn" onclick="toggleMisocioTheme()" title="Cambiar modo claro/oscuro">
                        <i class="fa-solid fa-moon" data-ms-theme-icon></i>
                    </button>
                    <button type="button" class="ms-modal-icon-btn ms-modal-close-btn" data-bs-dismiss="modal" aria-label="Cerrar" title="Cerrar">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            </div>

            <div class="modal-body p-3">
                {{-- Control de Zoom --}}
                <div class="p-2 px-3 mb-3 rounded-3" style="background: var(--ms-surface-elevated); border: 1px solid var(--ms-card-border);">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <span class="fw-bold small"><i class="fa-solid fa-magnifying-glass-plus text-primary me-1"></i>Tamaño de Pantalla</span>
                        <button type="button" class="badge border-0"
                                style="background: var(--ms-primary-soft); color: var(--ms-primary);"
                                onclick="misocioResetUiScale()" data-ms-zoom-value>100%</button>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="ms-modal-icon-btn" onclick="misocioAjustarEscalaDelta(-5)" aria-label="Reducir zoom">
                            <i class="fa-solid fa-minus"></i>
                        </button>
                        <input type="range" class="form-range ms-zoom-range flex-grow-1" min="80" max="200" step="5" value="100"
                               data-ms-zoom-slider oninput="misocioSetUiScale(this.value)">
                        <button type="button" class="ms-modal-icon-btn" onclick="misocioAjustarEscalaDelta(5)" aria-label="Aumentar zoom">
                            <i class="fa-solid fa-plus"></i>
                        </button>
                    </div>
                </div>

                {{-- Grid de Módulos (3 columnas) --}}
                <div class="row g-2">
                    @if(canManageTenant())
                    <div class="col-4">
                        <a href="{{ route('dashboard') }}" class="ms-mobile-tile">
                            <div class="ms-mobile-tile-icon" style="background: var(--ms-primary-soft); color: var(--ms-primary);">
                                <i class="fa-solid fa-house"></i>
                            </div>
                            <span>Dashboard</span>
                        </a>
                    </div>
                    @endif

                    @if(canManageTenant() && (ventasHabilitados() || comprasHabilitados()))
                    <div class="col-4">
                        <a href="{{ route('productos') }}" class="ms-mobile-tile">
                            <div class="ms-mobile-tile-icon" style="background: rgba(59,130,246,0.14); color: #3b82f6;">
                                <i class="fa-solid fa-box"></i>
                            </div>
                            <span>Productos</span>
                        </a>
                    </div>
                    <div class="col-4">
                        <a href="{{ route('categorias') }}" class="ms-mobile-tile">
                            <div class="ms-mobile-tile-icon" style="background: rgba(249,115,22,0.14); color: #f97316;">
                                <i class="fa-solid fa-layer-group"></i>
                            </div>
                            <span>Categorías</span>
                        </a>
                    </div>
                    @endif

                    @if(comprasHabilitados())
                    <div class="col-4">
                        <a href="{{ route('kardex') }}" class="ms-mobile-tile">
                            <div class="ms-mobile-tile-icon" style="background: rgba(139,92,246,0.14); color: #8b5cf6;">
                                <i class="fa-solid fa-clipboard-list"></i>
                            </div>
                            <span>Kardex</span>
                        </a>
                    </div>
                    <div class="col-4">
                        <a href="{{ route('inventarios') }}" class="ms-mobile-tile">
                            <div class="ms-mobile-tile-icon" style="background: rgba(6,182,212,0.14); color: #06b6d4;">
                                <i class="fa-solid fa-boxes-stacked"></i>
                            </div>
                            <span>Inventarios</span>
                        </a>
                    </div>
                    @endif

                    <div class="col-4">
                        <a href="{{ route('movimientos') }}" class="ms-mobile-tile">
                            <div class="ms-mobile-tile-icon" style="background: rgba(16,185,129,0.14); color: #10b981;">
                                <i class="fa-solid fa-file-invoice-dollar"></i>
                            </div>
                            <span>Movimientos</span>
                        </a>
                    </div>

                    @if(canManageTenant())
                    <div class="col-4">
                        <a href="{{ route('clientes') }}" class="ms-mobile-tile">
                            <div class="ms-mobile-tile-icon" style="background: rgba(34,197,94,0.14); color: #22c55e;">
                                <i class="fa-solid fa-users"></i>
                            </div>
                            <span>Clientes</span>
                        </a>
                    </div>
                    <div class="col-4">
                        <a href="{{ route('usuarios') }}" class="ms-mobile-tile">
                            <div class="ms-mobile-tile-icon" style="background: rgba(99,102,241,0.14); color: #6366f1;">
                                <i class="fa-solid fa-user-gear"></i>
                            </div>
                            <span>Usuarios</span>
                        </a>
                    </div>
                    @endif

                    @if(canManageTenant() && hospedajesHabilitados())
                    <div class="col-4">
                        <a href="{{ route('habitaciones') }}" class="ms-mobile-tile">
                            <div class="ms-mobile-tile-icon" style="background: rgba(20,184,166,0.14); color: #14b8a6;">
                                <i class="fa-solid fa-door-open"></i>
                            </div>
                            <span>Habitaciones</span>
                        </a>
                    </div>
                    <div class="col-4">
                        <a href="{{ route('hospedajes') }}" class="ms-mobile-tile">
                            <div class="ms-mobile-tile-icon" style="background: rgba(14,165,233,0.14); color: #0ea5e9;">
                                <i class="fa-solid fa-book"></i>
                            </div>
                            <span>Hospedajes</span>
                        </a>
                    </div>
                    <div class="col-4">
                        <a href="{{ route('tipos-habitacion') }}" class="ms-mobile-tile">
                            <div class="ms-mobile-tile-icon" style="background: rgba(236,72,153,0.14); color: #ec4899;">
                                <i class="fa-solid fa-tags"></i>
                            </div>
                            <span>Tarifas</span>
                        </a>
                    </div>
                    <div class="col-4">
                        <a href="{{ route('modalidades') }}" class="ms-mobile-tile">
                            <div class="ms-mobile-tile-icon" style="background: rgba(234,179,8,0.14); color: #eab308;">
                                <i class="fa-solid fa-clock"></i>
                            </div>
                            <span>Modalidades</span>
                        </a>
                    </div>
                    @endif

                    @if(canManageTenant())
                    <div class="col-4">
                        <a href="{{ route('suscripcion') }}" class="ms-mobile-tile">
                            <div class="ms-mobile-tile-icon" style="background: rgba(245,158,11,0.14); color: #f59e0b;">
                                <i class="fa-solid fa-credit-card"></i>
                            </div>
                            <span>Suscripción</span>
                        </a>
                    </div>
                    <div class="col-4">
                        <a href="{{ route('config') }}" class="ms-mobile-tile">
                            <div class="ms-mobile-tile-icon" style="background: rgba(100,116,139,0.16); color: #64748b;">
                                <i class="fa-solid fa-gear"></i>
                            </div>
                            <span>Config.</span>
                        </a>
                    </div>
                    @endif

                    <div class="col-4">
                        <a href="{{ route('tutoriales') }}" class="ms-mobile-tile">
                            <div class="ms-mobile-tile-icon" style="background: rgba(239,68,68,0.14); color: #ef4444;">
                                <i class="fa-brands fa-youtube"></i>
                            </div>
                            <span>Tutoriales</span>
                        </a>
                    </div>

                    @if(Auth::user()->isSuperAdmin())
                    <div class="col-4">
                        <a href="{{ route('admin.dashboard') }}" class="ms-mobile-tile">
                            <div class="ms-mobile-tile-icon" style="background: rgba(245,158,11,0.18); color: #d97706;">
                                <i class="fa-solid fa-crown"></i>
                            </div>
                            <span>Landlord</span>
                        </a>
                    </div>
                    @endif
                </div>

                {{-- Accesos rápidos de cuenta --}}
                <div class="d-flex flex-wrap gap-2 mt-3 pt-3 border-top" style="border-color: var(--ms-divider) !important;">
                    <button type="button" class="btn btn-sm btn-outline-primary flex-fill" data-bs-dismiss="modal"
                            onclick="this.blur(); Livewire.dispatch('openTenantSelector')">
                        <i class="fa-solid fa-store me-1"></i>Tienda
                    </button>
                    @if(canManageTenant())
                    <button type="button" class="btn btn-sm ms-modal-neutral-btn flex-fill" data-bs-dismiss="modal"
                            onclick="this.blur(); window.msAbrirCambiarUsuario ? window.msAbrirCambiarUsuario() : Livewire.dispatch('openCambiarUsuario')">
                        <i class="fa-solid fa-users me-1"></i>Usuario
                    </button>
                    @endif
                    <button type="button" class="btn btn-sm btn-outline-danger flex-fill" data-bs-dismiss="modal"
                            onclick="this.blur(); window.misocioConfirm({ title: '¿Cerrar sesión?', text: 'Saldrás de tu cuenta actual en MiSocio.', confirmButtonText: 'Sí, salir' }, () => document.getElementById('ms-logout-form').submit())">
                        <i class="fa-solid fa-power-off me-1"></i>Salir
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
