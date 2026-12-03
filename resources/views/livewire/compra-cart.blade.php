<div x-data x-on:actualizar-badge-compra.window="$wire.actualizarContador()">
    <a href="{{ $compraPendienteId ? route('compra', ['compraId' => $compraPendienteId]) : route('compras') }}"
       class="ms-nav-icon-btn {{ $compraPendienteId ? 'has-pending' : '' }} {{ request()->routeIs('compras', 'compra') ? 'active' : '' }}"
       title="{{ $compraPendienteId ? 'Continuar compra en proceso' : 'Compras' }}">
        <i class="fa-solid fa-basket-shopping"></i>
        @if($cantidadPendientes > 0)
            <span class="ms-cart-counter">
                {{ $cantidadPendientes }}
            </span>
        @endif
    </a>
</div>
