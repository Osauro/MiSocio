/* ============================================================================
   MiSocio UX Engine (inspirado en FADI Neo-POS, adaptado a MiSocio Multi-Tenant)
   - Tema Claro/Oscuro respetando el color dinámico del Tenant
   - Escala UI / Zoom (80% - 200%)
   - Orientación Adaptativa (Auto / Retrato / Paisaje)
   - Detector de Teclado Virtual (body.keyboard-open)
   - Enfoque inteligente de búsqueda + optimizador de teclado numérico
   - Gestos táctiles Swipe Izquierda / Derecha con indicador visual
   - Compresión de imágenes en cliente (Canvas)
   - Atajos globales de teclado (/, F4, ?, Alt+O, F10)
   - Monitor de operaciones pendientes + Notificaciones nativas y Web Push VAPID
   ============================================================================ */

(function () {
    'use strict';

    const STORAGE_KEYS = {
        THEME: 'ms_theme',
        SCALE: 'ms_ui_scale',
        ORIENTATION: 'ms_forced_orientation',
        SWIPE: 'ms_swipe_enabled',
    };

    const getConfig = () => window.MISOCIO_CONFIG || {};

    /* ========================================================================
       1. TEMA CLARO / OSCURO (manteniendo el color dinámico del Tenant)
       ======================================================================== */
    function applyMisocioTheme(theme) {
        const normalized = theme === 'dark' ? 'dark' : 'light';
        document.documentElement.setAttribute('data-theme', normalized);
        document.documentElement.setAttribute('data-bs-theme', normalized);
        try { localStorage.setItem(STORAGE_KEYS.THEME, normalized); } catch (e) {}

        document.querySelectorAll('[data-ms-theme-icon]').forEach((icon) => {
            icon.className = normalized === 'dark'
                ? 'fa-solid fa-sun text-warning'
                : 'fa-solid fa-moon';
        });
        document.querySelectorAll('[data-ms-theme-label]').forEach((el) => {
            el.textContent = normalized === 'dark' ? 'Modo Claro' : 'Modo Oscuro';
        });
    }

    function toggleMisocioTheme() {
        const current = document.documentElement.getAttribute('data-theme') || 'light';
        applyMisocioTheme(current === 'dark' ? 'light' : 'dark');
    }

    window.applyMisocioTheme = applyMisocioTheme;
    window.toggleMisocioTheme = toggleMisocioTheme;

    /* ========================================================================
       2. ZOOM / ESCALA GLOBAL DE INTERFAZ (80% - 200%)
       ======================================================================== */
    function misocioGetUiScale() {
        try {
            const raw = parseInt(localStorage.getItem(STORAGE_KEYS.SCALE) || '100', 10);
            if (!Number.isFinite(raw)) return 100;
            return Math.min(200, Math.max(80, raw));
        } catch (e) {
            return 100;
        }
    }

    function misocioSyncZoomUI(scale) {
        document.querySelectorAll('[data-ms-zoom-value]').forEach((el) => {
            el.textContent = scale + '%';
        });
        document.querySelectorAll('[data-ms-zoom-slider]').forEach((slider) => {
            if (parseInt(slider.value, 10) !== scale) {
                slider.value = scale;
            }
        });
    }

    function misocioSetUiScale(value) {
        const scale = Math.min(200, Math.max(80, Math.round((parseInt(value, 10) || 100) / 5) * 5));
        document.documentElement.style.setProperty('--ms-ui-scale', String(scale / 100));
        document.documentElement.style.fontSize = (scale) + '%';
        document.documentElement.dataset.msScale = String(scale);
        try { localStorage.setItem(STORAGE_KEYS.SCALE, String(scale)); } catch (e) {}
        misocioSyncZoomUI(scale);
        window.dispatchEvent(new CustomEvent('misocio:scale-changed', { detail: { scale } }));
    }

    function misocioAjustarEscalaDelta(delta) {
        misocioSetUiScale(misocioGetUiScale() + delta);
    }

    function misocioResetUiScale() {
        misocioSetUiScale(100);
    }

    window.misocioGetUiScale = misocioGetUiScale;
    window.misocioSetUiScale = misocioSetUiScale;
    window.misocioAjustarEscalaDelta = misocioAjustarEscalaDelta;
    window.misocioResetUiScale = misocioResetUiScale;

    /* ========================================================================
       3. ORIENTACIÓN ADAPTATIVA (Auto / Retrato / Paisaje)
       ======================================================================== */
    function misocioGetForcedOrientation() {
        try {
            const v = localStorage.getItem(STORAGE_KEYS.ORIENTATION);
            return (v === 'portrait' || v === 'landscape') ? v : null;
        } catch (e) {
            return null;
        }
    }

    function misocioAplicarOrientacion() {
        const html = document.documentElement;
        const forced = misocioGetForcedOrientation();
        const isNaturalPortrait = window.innerHeight > window.innerWidth;
        const effectivePortrait = forced ? (forced === 'portrait') : (isNaturalPortrait && window.innerWidth < 992);

        html.classList.remove('ms-portrait', 'ms-landscape', 'ms-forced-portrait', 'ms-forced-landscape');
        html.classList.add(effectivePortrait ? 'ms-portrait' : 'ms-landscape');

        if (forced === 'portrait') {
            html.classList.add('ms-forced-portrait');
        } else if (forced === 'landscape') {
            html.classList.add('ms-forced-landscape');
        }

        const labelText = forced === 'portrait'
            ? 'Retrato (fijo)'
            : (forced === 'landscape' ? 'Paisaje (fijo)' : 'Automática');

        document.querySelectorAll('[data-ms-orient-label]').forEach((el) => {
            el.textContent = labelText;
        });
        document.querySelectorAll('[data-ms-orient-btn]').forEach((btn) => {
            const mode = btn.getAttribute('data-ms-orient-btn');
            const active = (mode === 'auto' && !forced) || (mode === forced);
            btn.classList.toggle('active', active);
        });

        window.dispatchEvent(new CustomEvent('misocio:orientation-changed', {
            detail: { forced, portrait: effectivePortrait }
        }));
    }

    function misocioSetForcedOrientation(mode) {
        try {
            if (mode === 'portrait' || mode === 'landscape') {
                localStorage.setItem(STORAGE_KEYS.ORIENTATION, mode);
            } else {
                localStorage.removeItem(STORAGE_KEYS.ORIENTATION);
            }
        } catch (e) {}
        misocioAplicarOrientacion();
    }

    function misocioToggleForcedOrientation() {
        const forced = misocioGetForcedOrientation();
        if (!forced) {
            misocioSetForcedOrientation('portrait');
        } else if (forced === 'portrait') {
            misocioSetForcedOrientation('landscape');
        } else {
            misocioSetForcedOrientation('auto');
        }
    }

    window.misocioGetForcedOrientation = misocioGetForcedOrientation;
    window.misocioAplicarOrientacion = misocioAplicarOrientacion;
    window.misocioSetForcedOrientation = misocioSetForcedOrientation;
    window.misocioToggleForcedOrientation = misocioToggleForcedOrientation;

    /* ========================================================================
       4. DETECTOR DE TECLADO VIRTUAL (body.keyboard-open)
       ======================================================================== */
    function initVirtualKeyboardDetector() {
        let baselineHeight = window.innerHeight;
        let focusedInput = false;

        const updateKeyboardState = () => {
            if (!document.body) return;
            const isMobileWidth = window.innerWidth <= 991 || document.documentElement.classList.contains('ms-portrait');
            if (!isMobileWidth) {
                document.body.classList.remove('keyboard-open');
                return;
            }

            if (window.visualViewport) {
                const diff = window.innerHeight - window.visualViewport.height;
                if (diff > 140) {
                    document.body.classList.add('keyboard-open');
                } else {
                    document.body.classList.remove('keyboard-open');
                }
            } else {
                const diff = baselineHeight - window.innerHeight;
                document.body.classList.toggle('keyboard-open', focusedInput && diff > 140);
            }
        };

        if (window.visualViewport) {
            window.visualViewport.addEventListener('resize', updateKeyboardState);
        } else {
            window.addEventListener('resize', updateKeyboardState);
        }

        document.addEventListener('focusin', (e) => {
            if (e.target && e.target.matches('input, textarea, select')) {
                focusedInput = true;
                setTimeout(updateKeyboardState, 180);
            }
        });

        document.addEventListener('focusout', () => {
            focusedInput = false;
            setTimeout(() => {
                if (!document.activeElement || !document.activeElement.matches('input, textarea, select')) {
                    document.body && document.body.classList.remove('keyboard-open');
                }
            }, 220);
        });

        window.addEventListener('orientationchange', () => {
            setTimeout(() => {
                baselineHeight = window.innerHeight;
                updateKeyboardState();
            }, 300);
        });
    }

    /* ========================================================================
       5. ENFOQUE INTELIGENTE DE BÚSQUEDA (sin romper móvil ni modales)
       ======================================================================== */
    function misocioDebeOmitirFocusBuscador() {
        const html = document.documentElement;
        // En pantallas táctiles pequeñas o modo retrato, no abrir el teclado virtual automáticamente
        if (window.innerWidth < 992 || html.classList.contains('ms-portrait') || html.classList.contains('ms-forced-portrait')) {
            return true;
        }
        // Si hay modales, overlays, SweetAlert o menús abiertos
        if (document.querySelector('.modal.show, .swal2-container, .cu-overlay, .profile-sidebar.active, .ms-date-popover.show')) {
            return true;
        }
        // Si el usuario ya está editando otro campo
        const active = document.activeElement;
        if (active && active !== document.body && active.matches('input, textarea, select, [contenteditable="true"]')) {
            if (active.id !== 'buscar' && active.id !== 'searchInput') {
                return true;
            }
        }
        return false;
    }

    function misocioFocusBuscador(force = false) {
        if (!force && misocioDebeOmitirFocusBuscador()) return;
        const input = document.getElementById('buscar')
            || document.getElementById('buscadorVenta')
            || document.getElementById('buscadorCompra')
            || document.getElementById('buscadorPrestamo')
            || document.getElementById('searchInput');
        if (!input || input.disabled || input.offsetParent === null) return;

        try {
            input.focus({ preventScroll: true });
            if (force && typeof input.select === 'function') {
                input.select();
            }
        } catch (e) {}
    }

    window.misocioDebeOmitirFocusBuscador = misocioDebeOmitirFocusBuscador;
    window.misocioFocusBuscador = misocioFocusBuscador;

    /* ========================================================================
       6. OPTIMIZADOR GLOBAL DE TECLADO NUMÉRICO (sin mutar input.type)
       ======================================================================== */
    function misocioOptimizarInputsNumericos(root) {
        const container = root && root.querySelectorAll ? root : document;
        const inputs = container.querySelectorAll('input[type="number"]');
        inputs.forEach((input) => {
            if (input.dataset.msNumOpt === '1') return;
            const step = (input.getAttribute('step') || '').toLowerCase();
            const isDecimal = step === 'any' || (step.includes('.') && parseFloat(step) < 1);
            if (!input.hasAttribute('inputmode')) {
                input.setAttribute('inputmode', isDecimal ? 'decimal' : 'numeric');
            }
            if (!input.hasAttribute('enterkeyhint')) {
                input.setAttribute('enterkeyhint', 'done');
            }
            if (!input.hasAttribute('autocomplete')) {
                input.setAttribute('autocomplete', 'off');
            }
            input.dataset.msNumOpt = '1';
        });
    }

    window.misocioOptimizarInputsNumericos = misocioOptimizarInputsNumericos;

    /* ========================================================================
       7. COMPRESIÓN DE IMÁGENES EN CLIENTE (Canvas)
       ======================================================================== */
    function misocioComprimirImagen(file, opciones = {}) {
        const maxWidth = opciones.maxWidth || 1024;
        const maxHeight = opciones.maxHeight || 1024;
        const quality = opciones.quality || 0.82;
        const maxSizeKB = opciones.maxSizeKB || 250;

        return new Promise((resolve) => {
            if (!file || !file.type || !file.type.startsWith('image/')) {
                resolve(file);
                return;
            }
            // Preservar PNG pequeños (ej. logos con transparencia <= 250KB)
            if (file.type === 'image/png' && file.size <= maxSizeKB * 1024) {
                resolve(file);
                return;
            }
            if (file.size <= 120 * 1024) {
                resolve(file);
                return;
            }

            const reader = new FileReader();
            reader.onload = (ev) => {
                const img = new Image();
                img.onload = () => {
                    let { width, height } = img;
                    const ratio = Math.min(maxWidth / width, maxHeight / height, 1);
                    width = Math.max(1, Math.round(width * ratio));
                    height = Math.max(1, Math.round(height * ratio));

                    const canvas = document.createElement('canvas');
                    canvas.width = width;
                    canvas.height = height;
                    const ctx = canvas.getContext('2d');
                    if (!ctx) {
                        resolve(file);
                        return;
                    }

                    const keepPng = file.type === 'image/png';
                    if (!keepPng) {
                        ctx.fillStyle = '#ffffff';
                        ctx.fillRect(0, 0, width, height);
                    }
                    ctx.drawImage(img, 0, 0, width, height);

                    const mime = keepPng ? 'image/png' : 'image/jpeg';
                    canvas.toBlob((blob) => {
                        if (!blob || blob.size >= file.size) {
                            resolve(file);
                            return;
                        }
                        const ext = keepPng ? '.png' : '.jpg';
                        const baseName = (file.name || 'imagen').replace(/\.[^.]+$/, '');
                        const compressed = new File([blob], baseName + ext, {
                            type: mime,
                            lastModified: Date.now(),
                        });
                        resolve(compressed);
                    }, mime, quality);
                };
                img.onerror = () => resolve(file);
                img.src = ev.target.result;
            };
            reader.onerror = () => resolve(file);
            reader.readAsDataURL(file);
        });
    }

    async function misocioSubirImagenLivewire(inputEl, wireInstance, propertyName, opciones = {}) {
        const file = inputEl && inputEl.files && inputEl.files[0];
        if (!file || !wireInstance) return;

        // Limpiar input inmediatamente para permitir volver a seleccionar el mismo archivo
        try { inputEl.value = ''; } catch (e) {}

        const onFinish = () => {};
        const onError = () => {
            if (window.misocioToast) {
                window.misocioToast('error', 'No se pudo subir la imagen. Verifica el tamaño o formato e intenta nuevamente.');
            }
        };

        try {
            const compressed = await misocioComprimirImagen(file, opciones);
            wireInstance.upload(propertyName, compressed, onFinish, onError);
        } catch (err) {
            wireInstance.upload(propertyName, file, onFinish, onError);
        }
    }

    window.misocioComprimirImagen = misocioComprimirImagen;
    window.misocioSubirImagenLivewire = misocioSubirImagenLivewire;

    /* ========================================================================
       8. GESTOS TÁCTILES SWIPE IZQUIERDA / DERECHA (Nueva Venta / Compra)
       ======================================================================== */
    function isSwipeEnabled() {
        try {
            return localStorage.getItem(STORAGE_KEYS.SWIPE) !== '0';
        } catch (e) {
            return true;
        }
    }

    function misocioToggleSwipe(enabled) {
        const next = typeof enabled === 'boolean' ? enabled : !isSwipeEnabled();
        try { localStorage.setItem(STORAGE_KEYS.SWIPE, next ? '1' : '0'); } catch (e) {}
        document.querySelectorAll('[data-ms-swipe-toggle]').forEach((el) => {
            if (el.type === 'checkbox') el.checked = next;
        });
        document.querySelectorAll('[data-ms-swipe-label]').forEach((el) => {
            el.textContent = next ? 'Gestos Swipe: Activos' : 'Gestos Swipe: Desactivados';
        });
    }

    window.misocioToggleSwipe = misocioToggleSwipe;

    function initSwipeGestures() {
        const cfg = getConfig();
        if (!cfg.isTenantShell) return;

        // No activar swipe dentro de páginas de transacción activa (para no perder foco accidentalmente)
        const path = window.location.pathname || '';
        if (/^\/(venta|compra|prestamo|inventario)\/\d+/.test(path)) {
            return;
        }

        const rightTarget = cfg.swipeRight || null; // ej. { url: '/crear-venta', label: 'Nueva Venta', icon: 'fa-cart-plus' }
        const leftTarget = cfg.swipeLeft || null;   // ej. { url: '/crear-compra', label: 'Nueva Compra', icon: 'fa-truck-ramp-box' }
        if (!rightTarget && !leftTarget) return;

        // Crear indicador flotante sutil
        let pill = document.getElementById('ms-swipe-indicator');
        if (!pill) {
            pill = document.createElement('div');
            pill.id = 'ms-swipe-indicator';
            pill.className = 'ms-swipe-indicator';
            pill.setAttribute('aria-hidden', 'true');
            document.body.appendChild(pill);
        }

        const THRESHOLD = 120;
        const RESTRAINT = 80;
        const ALLOWED_TIME = 500;

        let startX = 0;
        let startY = 0;
        let startTime = 0;
        let tracking = false;

        const shouldIgnoreTarget = (target) => {
            if (!target || !target.closest) return true;
            if (document.querySelector('.modal.show, .swal2-container, .cu-overlay, .profile-sidebar.active, .ms-sidebar-dock.mobile-open')) {
                return true;
            }
            if (target.closest('input, textarea, select, button, [contenteditable="true"], .table-responsive, .overflow-auto, .slick-slider, .no-swipe, .ms-date-popover, .ms-mobile-nav')) {
                return true;
            }
            // Si el ancestro tiene scroll horizontal real, no interceptar
            let node = target;
            while (node && node !== document.body) {
                if (node.scrollWidth > node.clientWidth + 12) {
                    const style = window.getComputedStyle(node);
                    if (style.overflowX === 'auto' || style.overflowX === 'scroll') {
                        return true;
                    }
                }
                node = node.parentElement;
            }
            return false;
        };

        const hidePill = () => {
            pill.classList.remove('visible', 'ready', 'from-left', 'from-right');
        };

        document.addEventListener('touchstart', (e) => {
            if (!isSwipeEnabled() || e.touches.length !== 1) return;
            if (shouldIgnoreTarget(e.target)) return;

            const t = e.touches[0];
            startX = t.clientX;
            startY = t.clientY;
            startTime = Date.now();
            tracking = true;
        }, { passive: true });

        document.addEventListener('touchmove', (e) => {
            if (!tracking || e.touches.length !== 1) return;
            const t = e.touches[0];
            const distX = t.clientX - startX;
            const distY = Math.abs(t.clientY - startY);

            if (distY > RESTRAINT) {
                tracking = false;
                hidePill();
                return;
            }

            if (distX > 48 && rightTarget) {
                pill.innerHTML = `<i class="fa-solid ${rightTarget.icon || 'fa-cart-plus'}"></i><span>${rightTarget.label}</span>`;
                pill.className = 'ms-swipe-indicator visible from-left' + (distX >= THRESHOLD ? ' ready' : '');
            } else if (distX < -48 && leftTarget) {
                pill.innerHTML = `<i class="fa-solid ${leftTarget.icon || 'fa-truck-ramp-box'}"></i><span>${leftTarget.label}</span>`;
                pill.className = 'ms-swipe-indicator visible from-right' + (Math.abs(distX) >= THRESHOLD ? ' ready' : '');
            } else {
                hidePill();
            }
        }, { passive: true });

        document.addEventListener('touchend', (e) => {
            if (!tracking) return;
            tracking = false;
            hidePill();

            const t = e.changedTouches[0];
            if (!t) return;
            const distX = t.clientX - startX;
            const distY = Math.abs(t.clientY - startY);
            const elapsed = Date.now() - startTime;

            if (elapsed <= ALLOWED_TIME && distY <= RESTRAINT) {
                if (distX >= THRESHOLD && rightTarget && rightTarget.url) {
                    window.location.href = rightTarget.url;
                } else if (distX <= -THRESHOLD && leftTarget && leftTarget.url) {
                    window.location.href = leftTarget.url;
                }
            }
        }, { passive: true });

        document.addEventListener('touchcancel', () => {
            tracking = false;
            hidePill();
        }, { passive: true });
    }

    /* ========================================================================
       9. ATAJOS GLOBALES DE TECLADO (/, F2, ?, Alt+O, F10)
       ======================================================================== */
    let _lastCuDispatchAt = 0;

    function msAbrirCambiarUsuario() {
        if (!CONFIG.canSwitchUser) return;
        const now = Date.now();
        if (now - _lastCuDispatchAt < 500) return;
        if (document.querySelector('.cu-overlay')) return;
        _lastCuDispatchAt = now;
        if (window.Livewire && typeof window.Livewire.dispatch === 'function') {
            window.Livewire.dispatch('openCambiarUsuario');
        }
    }

    window.msAbrirCambiarUsuario = msAbrirCambiarUsuario;

    function initGlobalShortcuts() {
        if (window.__msGlobalShortcutsBound) return;
        window.__msGlobalShortcutsBound = true;

        document.addEventListener('keydown', (e) => {
            if (!e.isTrusted || e.repeat) return;

            const active = document.activeElement;
            const inEditable = active && active.matches('input, textarea, select, [contenteditable="true"]');

            // F2 (solo administradores, sin modificadores y fuera de inputs editables): abrir cambio rápido de usuario
            if (e.key === 'F2' && CONFIG.canSwitchUser && !inEditable && !e.ctrlKey && !e.metaKey && !e.altKey && !e.shiftKey) {
                if (document.querySelector('.modal.show, .swal2-container, .cu-overlay')) return;
                e.preventDefault();
                msAbrirCambiarUsuario();
                return;
            }

            // / (cuando no se escribe en un input): enfocar buscador
            if (e.key === '/' && !inEditable && !e.ctrlKey && !e.metaKey && !e.altKey) {
                const buscador = document.getElementById('buscar') || document.getElementById('searchInput');
                if (buscador && buscador.offsetParent !== null) {
                    e.preventDefault();
                    misocioFocusBuscador(true);
                }
                return;
            }

            // ? (cuando no se escribe en un input): abrir modal de atajos
            if (e.key === '?' && !inEditable && !e.ctrlKey && !e.metaKey && !e.altKey) {
                const modalEl = document.getElementById('modalShortcutsHelp');
                if (modalEl && window.bootstrap && window.bootstrap.Modal) {
                    e.preventDefault();
                    window.bootstrap.Modal.getOrCreateInstance(modalEl).toggle();
                }
                return;
            }

            // Alt + O: alternar orientación
            if (e.altKey && !e.ctrlKey && !e.metaKey && (e.key === 'o' || e.key === 'O')) {
                e.preventDefault();
                misocioToggleForcedOrientation();
                return;
            }

            // F10: cerrar sesión con SweetAlert2
            if (e.key === 'F10' && !e.ctrlKey && !e.metaKey && !e.altKey && !e.shiftKey) {
                e.preventDefault();
                const logoutForm = document.getElementById('ms-logout-form');
                if (logoutForm && typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: '¿Cerrar sesión?',
                        text: 'Saldrás de tu cuenta actual en MiSocio.',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Sí, cerrar sesión',
                        cancelButtonText: 'Cancelar',
                        confirmButtonColor: '#ef4444',
                        customClass: { container: 'swal2-above-overlay' },
                    }).then((res) => {
                        if (res.isConfirmed) logoutForm.submit();
                    });
                }
            }
        });
    }

    /* ========================================================================
       10. HELPERS SWEETALERT2 UNIFICADOS (sin confirm() nativos)
       ======================================================================== */
    function misocioConfirm(options, onConfirm) {
        const opts = Object.assign({
            title: '¿Estás seguro?',
            text: '',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, continuar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            customClass: { container: 'swal2-above-overlay' },
        }, options || {});

        if (typeof Swal === 'undefined') {
            if (typeof onConfirm === 'function') onConfirm();
            return Promise.resolve({ isConfirmed: true });
        }

        return Swal.fire(opts).then((result) => {
            if (result.isConfirmed && typeof onConfirm === 'function') {
                onConfirm();
            }
            return result;
        });
    }

    function misocioToast(icon, title, timer = 3200) {
        if (typeof Swal === 'undefined') return;
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: icon || 'info',
            title: title || '',
            showConfirmButton: false,
            timer,
            timerProgressBar: true,
            customClass: { container: 'swal2-above-overlay' },
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer);
                toast.addEventListener('mouseleave', Swal.resumeTimer);
            },
        });
    }

    window.misocioConfirm = misocioConfirm;
    window.misocioToast = misocioToast;

    /* ========================================================================
       11. MONITOR DE OPERACIONES PENDIENTES + WEB PUSH VAPID
       ======================================================================== */
    const NOTIF_STORAGE_KEY = 'ms_notified_ops_v1';
    let notifPollTimer = null;

    function urlBase64ToUint8Array(base64String) {
        const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
        const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
        const rawData = window.atob(base64);
        const outputArray = new Uint8Array(rawData.length);
        for (let i = 0; i < rawData.length; ++i) {
            outputArray[i] = rawData.charCodeAt(i);
        }
        return outputArray;
    }

    function updateNotificationStatusUI() {
        const supported = ('Notification' in window);
        const perm = supported ? Notification.permission : 'unsupported';

        let text = 'Alertas no soportadas';
        let badgeClass = 'bg-secondary';
        if (perm === 'granted') {
            text = 'Alertas activas';
            badgeClass = 'bg-success';
        } else if (perm === 'denied') {
            text = 'Alertas bloqueadas';
            badgeClass = 'bg-danger';
        } else if (perm === 'default') {
            text = 'Activar alertas';
            badgeClass = 'bg-warning text-dark';
        }

        document.querySelectorAll('[data-ms-notif-status]').forEach((el) => {
            el.textContent = text;
        });
        document.querySelectorAll('[data-ms-notif-badge]').forEach((el) => {
            el.className = 'badge rounded-pill ' + badgeClass;
            el.textContent = perm === 'granted' ? 'ON' : (perm === 'denied' ? 'OFF' : '!');
        });
    }

    async function misocioRegistrarPush(forceResubscribe = false) {
        const cfg = getConfig();
        if (!cfg.vapidPublicKey || !cfg.pushSubscribeUrl) return false;
        if (!('serviceWorker' in navigator) || !('PushManager' in window)) return false;
        if (typeof Notification === 'undefined' || Notification.permission !== 'granted') return false;

        try {
            const reg = await navigator.serviceWorker.ready;
            let sub = await reg.pushManager.getSubscription();
            if (sub && forceResubscribe) {
                await sub.unsubscribe();
                sub = null;
            }
            if (!sub) {
                sub = await reg.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: urlBase64ToUint8Array(cfg.vapidPublicKey),
                });
            }

            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const payload = sub.toJSON();
            payload.content_encoding = (PushManager.supportedContentEncodings && PushManager.supportedContentEncodings[0]) || 'aesgcm';

            const res = await fetch(cfg.pushSubscribeUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                credentials: 'same-origin',
                body: JSON.stringify(payload),
            });
            return res.ok;
        } catch (err) {
            console.warn('[MiSocio Push] No se pudo registrar suscripción:', err);
            return false;
        }
    }

    async function misocioActivarNotificaciones() {
        if (!('Notification' in window)) {
            misocioToast('warning', 'Tu navegador no soporta notificaciones nativas.');
            return false;
        }

        if (Notification.permission === 'denied') {
            misocioToast('error', 'Las notificaciones están bloqueadas. Habilítalas en el candado de tu navegador.');
            updateNotificationStatusUI();
            return false;
        }

        let perm = Notification.permission;
        if (perm === 'default') {
            perm = await Notification.requestPermission();
        }
        updateNotificationStatusUI();

        if (perm === 'granted') {
            await misocioRegistrarPush(false);
            misocioToast('success', 'Alertas activadas para operaciones pendientes.');
            misocioMostrarNotificacionNativa({
                title: 'MiSocio · Alertas activadas',
                body: 'Recibirás avisos cuando tengas ventas, compras o préstamos pendientes por más de 5 minutos.',
                url: window.location.pathname,
                tag: 'misocio-test-ok',
            });
            return true;
        }

        return false;
    }

    async function misocioMostrarNotificacionNativa({ title, body, url, tag }) {
        if (!('Notification' in window) || Notification.permission !== 'granted') return;

        const icon = '/assets/images/icon-192.png';
        const data = { url: url || '/ventas' };

        try {
            if ('serviceWorker' in navigator) {
                const reg = await navigator.serviceWorker.getRegistration();
                if (reg && reg.showNotification) {
                    await reg.showNotification(title, {
                        body,
                        icon,
                        badge: icon,
                        tag: tag || 'misocio-pendiente',
                        renotify: true,
                        requireInteraction: true,
                        vibrate: [200, 100, 200],
                        data,
                    });
                    return;
                }
            }
            const n = new Notification(title, { body, icon, tag });
            n.onclick = () => {
                window.focus();
                if (url) window.location.href = url;
                n.close();
            };
        } catch (err) {
            console.warn('[MiSocio Notif]', err);
        }
    }

    async function misocioCheckOperacionesPendientes() {
        const cfg = getConfig();
        if (!cfg.pendingOpsUrl) return;
        if (document.visibilityState === 'hidden') return;

        try {
            const res = await fetch(cfg.pendingOpsUrl, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                cache: 'no-store',
            });
            if (!res.ok) return;
            const data = await res.json();
            const ops = Array.isArray(data.operaciones) ? data.operaciones : [];
            if (ops.length === 0) return;

            let notified = {};
            try { notified = JSON.parse(sessionStorage.getItem(NOTIF_STORAGE_KEY) || '{}'); } catch (e) {}
            const now = Date.now();
            const COOLDOWN_MS = 10 * 60 * 1000; // Re-notificar cada 10 minutos si sigue pendiente

            for (const op of ops) {
                const key = `${op.tipo}-${op.id}`;
                const last = notified[key] || 0;
                if (now - last < COOLDOWN_MS) continue;

                // No molestar si el usuario ya está exactamente en esa operación
                if (window.location.pathname === op.url) continue;

                notified[key] = now;
                const tipoLabel = op.tipo === 'venta' ? 'Venta' : (op.tipo === 'compra' ? 'Compra' : 'Préstamo');
                const title = `${tipoLabel} #${op.numero_folio || op.id} pendiente (${op.minutos} min)`;
                const body = `${op.items_count} ítem(s) · Bs. ${Number(op.total || 0).toFixed(2)}. Toca para finalizar.`;

                if ('Notification' in window && Notification.permission === 'granted') {
                    misocioMostrarNotificacionNativa({
                        title,
                        body,
                        url: op.url,
                        tag: `misocio-op-${key}`,
                    });
                } else {
                    misocioToast('warning', `${title} — ${body}`, 5500);
                }
            }

            try { sessionStorage.setItem(NOTIF_STORAGE_KEY, JSON.stringify(notified)); } catch (e) {}
        } catch (err) {
            // Silencioso ante desconexión momentánea
        }
    }

    function initPendingOpsMonitor() {
        const cfg = getConfig();
        updateNotificationStatusUI();

        if (!cfg.isTenantShell || !cfg.pendingOpsUrl) return;

        if ('Notification' in window && Notification.permission === 'granted') {
            misocioRegistrarPush(false);
        }

        // Primera verificación a los 12s y luego cada 60s
        setTimeout(misocioCheckOperacionesPendientes, 12000);
        if (notifPollTimer) clearInterval(notifPollTimer);
        notifPollTimer = setInterval(misocioCheckOperacionesPendientes, 60000);

        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') {
                misocioCheckOperacionesPendientes();
            }
        });
    }

    window.misocioActivarNotificaciones = misocioActivarNotificaciones;
    window.misocioRegistrarPush = misocioRegistrarPush;
    window.misocioCheckOperacionesPendientes = misocioCheckOperacionesPendientes;
    window.misocioMostrarNotificacionNativa = misocioMostrarNotificacionNativa;

    /* ========================================================================
       12. INICIALIZACIÓN GLOBAL + HOOKS LIVEWIRE 4
       ======================================================================== */
    function initAll() {
        applyMisocioTheme(localStorage.getItem(STORAGE_KEYS.THEME) || 'light');
        misocioSetUiScale(misocioGetUiScale());
        misocioAplicarOrientacion();
        misocioToggleSwipe(isSwipeEnabled());
        misocioOptimizarInputsNumericos(document);
        initVirtualKeyboardDetector();
        initSwipeGestures();
        initGlobalShortcuts();
        initPendingOpsMonitor();

        // Foco inicial solo en escritorio
        setTimeout(() => misocioFocusBuscador(false), 120);

        // Observar nuevos inputs numéricos en el DOM
        if (typeof MutationObserver !== 'undefined' && document.body) {
            const numObserver = new MutationObserver((mutations) => {
                for (const m of mutations) {
                    if (m.addedNodes && m.addedNodes.length) {
                        misocioOptimizarInputsNumericos(document);
                        break;
                    }
                }
            });
            numObserver.observe(document.body, { childList: true, subtree: true });
        }

        window.addEventListener('resize', misocioAplicarOrientacion);
        window.addEventListener('orientationchange', () => setTimeout(misocioAplicarOrientacion, 150));
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }

    document.addEventListener('livewire:init', () => {
        if (window.Livewire && Livewire.hook) {
            Livewire.hook('morph.updated', () => {
                misocioOptimizarInputsNumericos(document);
            });
        }
        if (window.Livewire && Livewire.on) {
            Livewire.on('focusBuscador', () => {
                setTimeout(() => misocioFocusBuscador(false), 60);
            });
            Livewire.on('clear-global-search', () => {
                const input = document.getElementById('buscar');
                if (input && input.value !== '') {
                    input.value = '';
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                }
            });
        }
    });
})();
