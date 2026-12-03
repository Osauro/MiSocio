<div x-data x-on:actualizar-badge-venta.window="$wire.actualizarContador()">
    <a href="{{ $ventaPendienteId ? route('venta', ['ventaId' => $ventaPendienteId]) : route('ventas') }}"
       class="ms-nav-icon-btn {{ $ventaPendienteId ? 'has-pending' : '' }} {{ request()->routeIs('ventas', 'venta') ? 'active' : '' }}"
       title="{{ $ventaPendienteId ? 'Continuar venta en proceso' : 'Ventas' }}">
        <i class="fa-solid fa-shopping-cart"></i>
        @if($cantidadPendientes > 0)
            <span class="ms-cart-counter">
                {{ $cantidadPendientes }}
            </span>
        @endif
    </a>
</div>
