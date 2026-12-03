<div x-data x-on:actualizar-badge-prestamo.window="$wire.actualizarContador()">
    <a href="{{ $prestamoPendienteId ? route('prestamo', ['prestamoId' => $prestamoPendienteId]) : route('prestamos') }}"
       class="ms-nav-icon-btn {{ $prestamoPendienteId ? 'has-pending' : '' }} {{ request()->routeIs('prestamos', 'prestamo') ? 'active' : '' }}"
       title="{{ $prestamoPendienteId ? 'Continuar préstamo en proceso' : 'Préstamos' }}">
        <i class="fa-solid fa-handshake"></i>
        @if($cantidadItems > 0)
            <span class="ms-cart-counter warning">
                {{ $cantidadItems }}
            </span>
        @endif
    </a>
</div>
