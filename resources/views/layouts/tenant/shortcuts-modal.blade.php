{{-- Modal de Atajos de Teclado y Gestos (Bootstrap 5) --}}
<div class="modal fade" id="modalShortcutsHelp" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mx-auto" style="max-width: 490px;">
        <div class="modal-content">
            <div class="modal-header py-3 px-3" style="background: var(--ms-surface-elevated);">
                <div class="d-flex align-items-center gap-2">
                    <div class="d-flex align-items-center justify-content-center rounded-3"
                         style="width: 34px; height: 34px; background: var(--ms-primary-soft); color: var(--ms-primary);">
                        <i class="fa-solid fa-keyboard"></i>
                    </div>
                    <h5 class="modal-title fw-bold mb-0 fs-6">Atajos de Teclado y Gestos</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body p-3" style="max-height: 70vh; overflow-y: auto;">
                <div class="mb-2">
                    <span class="text-uppercase fw-bold" style="font-size: 0.7rem; letter-spacing: 0.06em; color: var(--ms-primary);">
                        <i class="fa-solid fa-globe me-1"></i> Atajos Globales
                    </span>
                </div>
                <div class="ms-shortcuts-list mb-3">
                    <div class="ms-shortcut-item">
                        <span>Enfocar buscador global</span>
                        <span class="ms-kbd">/</span>
                    </div>
                    @if(canManageTenant())
                    <div class="ms-shortcut-item">
                        <span>Cambio rápido de usuario</span>
                        <span class="ms-kbd">F2</span>
                    </div>
                    @endif
                    <div class="ms-shortcut-item">
                        <span>Alternar vista Auto / Retrato / Paisaje</span>
                        <div class="d-flex gap-1"><span class="ms-kbd">Alt</span><span class="ms-kbd">O</span></div>
                    </div>
                    <div class="ms-shortcut-item">
                        <span>Mostrar / ocultar esta guía</span>
                        <span class="ms-kbd">?</span>
                    </div>
                    <div class="ms-shortcut-item">
                        <span>Cerrar sesión</span>
                        <span class="ms-kbd">F10</span>
                    </div>
                </div>

                <div class="mb-2">
                    <span class="text-uppercase fw-bold" style="font-size: 0.7rem; letter-spacing: 0.06em; color: var(--ms-success);">
                        <i class="fa-solid fa-cart-shopping me-1"></i> En Ventas, Compras y Préstamos
                    </span>
                </div>
                <div class="ms-shortcuts-list mb-3">
                    <div class="ms-shortcut-item">
                        <span>Iniciar cobro / finalizar operación</span>
                        <div class="d-flex gap-1"><span class="ms-kbd">Ctrl</span><span class="ms-kbd">Enter</span></div>
                    </div>
                    <div class="ms-shortcut-item">
                        <span>Avanzar paso en flujo de pago</span>
                        <span class="ms-kbd">Enter</span>
                    </div>
                    <div class="ms-shortcut-item">
                        <span>Retroceder paso o cerrar modal</span>
                        <span class="ms-kbd">Esc</span>
                    </div>
                </div>

                <div class="mb-2">
                    <span class="text-uppercase fw-bold" style="font-size: 0.7rem; letter-spacing: 0.06em; color: var(--ms-info);">
                        <i class="fa-solid fa-hand-pointer me-1"></i> Gestos Táctiles (Móvil / Tablet)
                    </span>
                </div>
                <div class="ms-shortcuts-list">
                    @if(ventasHabilitados())
                    <div class="ms-shortcut-item">
                        <span>Deslizar hacia la derecha</span>
                        <span class="badge bg-success-subtle text-success border border-success-subtle">Nueva Venta →</span>
                    </div>
                    @endif
                    @if(comprasHabilitados() && canManageTenant())
                    <div class="ms-shortcut-item">
                        <span>Deslizar hacia la izquierda</span>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">← Nueva Compra</span>
                    </div>
                    @endif
                </div>
            </div>

            <div class="modal-footer py-2 justify-content-center" style="background: var(--ms-surface-elevated);">
                <small class="text-muted">Los gestos táctiles pueden activarse o desactivarse desde el menú de usuario.</small>
            </div>
        </div>
    </div>
</div>
