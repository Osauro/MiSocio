<div class="ms-sidebar-backdrop" id="ms-sidebar-backdrop" onclick="msToggleMobileSidebar(true)"></div>

<div class="ms-sidebar-dock">
    <aside class="ms-sidebar" id="ms-sidebar" aria-label="Menú lateral">
        {{-- Cabecera móvil del drawer --}}
        <div class="d-flex d-lg-none align-items-center justify-content-between px-3 py-3 border-bottom"
             style="border-color: var(--ms-divider) !important;">
            <div class="d-flex align-items-center gap-2">
                <img src="{{ asset('assets/images/icon-192.png') }}" alt="MiSocio" style="width: 30px; height: 30px; border-radius: 50%; object-fit: cover;">
                <span class="fw-bold">{{ currentTenant()?->name ?? 'MiSocio' }}</span>
            </div>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="msToggleMobileSidebar(true)">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        {{-- Contenedor scrollable del menú lateral --}}
        <nav class="ms-sidebar-scrollable main-sidebar" id="main-sidebar">

            @if(canManageTenant())
                <div class="ms-sidebar-group-title">Principal</div>
                <a class="ms-sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                    <i class="fa-solid fa-house"></i>
                    <span class="ms-sidebar-label">Dashboard</span>
                </a>
            @endif

            {{-- Operaciones POS --}}
            @if(ventasHabilitados() || comprasHabilitados() || prestamosHabilitados())
                <div class="ms-sidebar-group-title">Operaciones</div>

                @if(ventasHabilitados())
                    <a class="ms-sidebar-link {{ request()->routeIs('ventas', 'venta') ? 'active' : '' }}" href="{{ route('ventas') }}">
                        <i class="fa-solid fa-cart-shopping"></i>
                        <span class="ms-sidebar-label">Ventas</span>
                    </a>
                @endif

                @if(comprasHabilitados())
                    <a class="ms-sidebar-link {{ request()->routeIs('compras', 'compra') ? 'active' : '' }}" href="{{ route('compras') }}">
                        <i class="fa-solid fa-basket-shopping"></i>
                        <span class="ms-sidebar-label">Compras</span>
                    </a>
                @endif

                @if(prestamosHabilitados() && canManageTenant())
                    <a class="ms-sidebar-link {{ request()->routeIs('prestamos', 'prestamo') ? 'active' : '' }}" href="{{ route('prestamos') }}">
                        <i class="fa-solid fa-handshake"></i>
                        <span class="ms-sidebar-label">Préstamos</span>
                    </a>
                @endif

                <a class="ms-sidebar-link {{ request()->routeIs('movimientos') ? 'active' : '' }}" href="{{ route('movimientos') }}">
                    <i class="fa-solid fa-file-invoice-dollar"></i>
                    <span class="ms-sidebar-label">Movimientos</span>
                </a>
            @endif

            {{-- Catálogo & Stock --}}
            @if((canManageTenant() && (ventasHabilitados() || comprasHabilitados())) || comprasHabilitados())
                <div class="ms-sidebar-group-title">Catálogo &amp; Stock</div>

                @if(canManageTenant() && (ventasHabilitados() || comprasHabilitados()))
                    <a class="ms-sidebar-link {{ request()->routeIs('productos') ? 'active' : '' }}" href="{{ route('productos') }}">
                        <i class="fa-solid fa-box"></i>
                        <span class="ms-sidebar-label">Productos</span>
                    </a>
                    <a class="ms-sidebar-link {{ request()->routeIs('categorias') ? 'active' : '' }}" href="{{ route('categorias') }}">
                        <i class="fa-solid fa-layer-group"></i>
                        <span class="ms-sidebar-label">Categorías</span>
                    </a>
                @endif

                @if(comprasHabilitados())
                    <a class="ms-sidebar-link {{ request()->routeIs('kardex') ? 'active' : '' }}" href="{{ route('kardex') }}">
                        <i class="fa-solid fa-clipboard-list"></i>
                        <span class="ms-sidebar-label">Kardex</span>
                    </a>
                    <a class="ms-sidebar-link {{ request()->routeIs('inventarios', 'inventario') ? 'active' : '' }}" href="{{ route('inventarios') }}">
                        <i class="fa-solid fa-boxes-stacked"></i>
                        <span class="ms-sidebar-label">Inventarios</span>
                    </a>
                @endif
            @endif

            {{-- Hospedaje --}}
            @if(canManageTenant() && hospedajesHabilitados())
                <div class="ms-sidebar-group-title">Hospedaje</div>
                <a class="ms-sidebar-link {{ request()->routeIs('habitaciones') ? 'active' : '' }}" href="{{ route('habitaciones') }}">
                    <i class="fa-solid fa-door-open"></i>
                    <span class="ms-sidebar-label">Habitaciones</span>
                </a>
                <a class="ms-sidebar-link {{ request()->routeIs('hospedajes') ? 'active' : '' }}" href="{{ route('hospedajes') }}">
                    <i class="fa-solid fa-book"></i>
                    <span class="ms-sidebar-label">Historial Hosp.</span>
                </a>
                <a class="ms-sidebar-link {{ request()->routeIs('tipos-habitacion') ? 'active' : '' }}" href="{{ route('tipos-habitacion') }}">
                    <i class="fa-solid fa-tags"></i>
                    <span class="ms-sidebar-label">Tarifas</span>
                </a>
                <a class="ms-sidebar-link {{ request()->routeIs('modalidades') ? 'active' : '' }}" href="{{ route('modalidades') }}">
                    <i class="fa-solid fa-clock"></i>
                    <span class="ms-sidebar-label">Modalidades</span>
                </a>
            @endif

            {{-- Administración --}}
            @if(canManageTenant())
                <div class="ms-sidebar-group-title">Administración</div>
                <a class="ms-sidebar-link {{ request()->routeIs('clientes') ? 'active' : '' }}" href="{{ route('clientes') }}">
                    <i class="fa-solid fa-users"></i>
                    <span class="ms-sidebar-label">Clientes</span>
                </a>
                <a class="ms-sidebar-link {{ request()->routeIs('usuarios') ? 'active' : '' }}" href="{{ route('usuarios') }}">
                    <i class="fa-solid fa-user-gear"></i>
                    <span class="ms-sidebar-label">Usuarios</span>
                </a>
                <a class="ms-sidebar-link {{ request()->routeIs('suscripcion') ? 'active' : '' }}" href="{{ route('suscripcion') }}">
                    <i class="fa-solid fa-credit-card"></i>
                    <span class="ms-sidebar-label">Suscripción</span>
                </a>
                <a class="ms-sidebar-link {{ request()->routeIs('config') ? 'active' : '' }}" href="{{ route('config') }}">
                    <i class="fa-solid fa-gear"></i>
                    <span class="ms-sidebar-label">Configuración</span>
                </a>
            @endif

            {{-- Ayuda --}}
            <div class="ms-sidebar-group-title">Ayuda</div>
            <a class="ms-sidebar-link {{ request()->routeIs('tutoriales') ? 'active' : '' }}" href="{{ route('tutoriales') }}">
                <i class="fa-brands fa-youtube" style="color: #ef4444;"></i>
                <span class="ms-sidebar-label">Tutoriales</span>
            </a>
        </nav>
    </aside>
</div>
