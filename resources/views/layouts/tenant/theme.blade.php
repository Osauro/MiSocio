<?php header('Content-Type: text/html; charset=UTF-8'); ?>
@php
    $currentTenant = currentTenant();
    $themeNumber = $currentTenant?->theme_number ?? 5;
    $themeColor = getThemeColor();
    config(['livewire.navigate.progress_bar_color' => $themeColor]);

    $swipeRight = null;
    if (ventasHabilitados()) {
        $swipeRight = [
            'url'   => route('ventas.crear'),
            'label' => 'Nueva Venta',
            'icon'  => 'fa-cart-plus',
        ];
    }

    $swipeLeft = null;
    if (comprasHabilitados() && canManageTenant()) {
        $swipeLeft = [
            'url'   => route('compras.crear'),
            'label' => 'Nueva Compra',
            'icon'  => 'fa-basket-shopping',
        ];
    } elseif (ventasHabilitados()) {
        $swipeLeft = [
            'url'   => route('ventas.crear'),
            'label' => 'Nueva Venta',
            'icon'  => 'fa-cart-plus',
        ];
    } elseif (hospedajesHabilitados() && canManageTenant()) {
        $swipeLeft = [
            'url'   => route('habitaciones'),
            'label' => 'Habitaciones',
            'icon'  => 'fa-bed',
        ];
    }
@endphp
<!DOCTYPE html>
<html lang="es" data-theme="light">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <meta name="description" content="MiSocio — Panel de gestión de tu negocio. Ventas, inventario, compras y más." />
    <meta name="robots" content="noindex, nofollow" />
    <meta name="author" content="MiSocio" />
    <title>@yield('title', ($currentTenant?->name ? $currentTenant->name . ' · MiSocio' : config('app.name', 'MiSocio')))</title>

    {{-- Anti-flicker: aplica tema, escala y orientación antes del primer pintado --}}
    <script>
        (function () {
            try {
                var t = localStorage.getItem('ms_theme') || 'light';
                document.documentElement.setAttribute('data-theme', t === 'dark' ? 'dark' : 'light');
                document.documentElement.setAttribute('data-bs-theme', t === 'dark' ? 'dark' : 'light');
                var s = parseInt(localStorage.getItem('ms_ui_scale') || '100', 10);
                if (Number.isFinite(s) && s >= 80 && s <= 200) {
                    document.documentElement.style.fontSize = s + '%';
                }
                var o = localStorage.getItem('ms_forced_orientation');
                if (o === 'portrait') {
                    document.documentElement.classList.add('ms-portrait', 'ms-forced-portrait');
                } else if (o === 'landscape') {
                    document.documentElement.classList.add('ms-landscape', 'ms-forced-landscape');
                }
            } catch (e) {}
        })();
    </script>

    <!-- Favicon -->
    <link rel="icon" href="{{ asset('assets/images/icon-192.png') }}" type="image/png" />
    <link rel="shortcut icon" href="{{ asset('assets/images/icon-192.png') }}" type="image/png" />

    <!-- PWA -->
    <link rel="manifest" href="/manifest.json?theme={{ $themeNumber }}" />
    <link rel="apple-touch-icon" href="/assets/images/icon-192.png" />
    <link rel="apple-touch-startup-image" href="/assets/images/misocio.png" />
    <meta name="mobile-web-app-capable" content="yes" />
    <meta name="apple-mobile-web-app-capable" content="yes" />
    <meta name="apple-mobile-web-app-status-bar-style" content="default" />
    <meta name="apple-mobile-web-app-title" content="MiSocio" />
    <meta name="theme-color" content="{{ $themeColor }}" />
    <meta name="msapplication-navbutton-color" content="{{ $themeColor }}" />

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="" />
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:opsz,wght@6..12,300;6..12,400;6..12,500;6..12,600;6..12,700;6..12,800;6..12,900&display=swap" rel="stylesheet" />

    <!-- Iconos y Base -->
    <link rel="stylesheet" href="{{ asset('assets/css/iconly-icon.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/themify.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/fontawesome-min.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}" />
    <link id="color" rel="stylesheet" href="{{ asset('assets/css/color-' . $themeNumber . '.css') }}?v={{ $themeNumber }}" media="screen" />

    <style>
        :root {
            --theme-default: {{ $themeColor }};
            --primary-color: {{ $themeColor }};
            --livewire-progress-bar-color: {{ $themeColor }} !important;
        }
        [x-cloak] { display: none !important; }
        .modal-backdrop { z-index: 1065 !important; }
        .modal, .modal.fade.show.d-block, .modal.show { z-index: 1070 !important; }
    </style>
    <script>
        document.documentElement.style.setProperty('--livewire-progress-bar-color', '{{ $themeColor }}', 'important');
    </script>

    <!-- Custom CSS + Nuevo Design System MiSocio (estilo FADI + color dinámico tenant) -->
    <link rel="stylesheet" href="{{ asset('assets/css/custom.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/misocio-ui.css') }}?v=9" />

    @stack('styles')
</head>

<body class="ms-tenant-shell">
    <!-- Splash Screen PWA -->
    <div id="pwa-splash" style="position:fixed;inset:0;z-index:99999;background:#fff;display:flex;align-items:center;justify-content:center;transition:opacity .4s ease">
        <img src="/assets/images/misocio.png" alt="MiSocio" style="max-width:100%;max-height:100%;object-fit:contain" />
    </div>
    <script>
        (function(){
            function hideSplash(){
                var s=document.getElementById('pwa-splash');
                if(!s)return;
                s.style.opacity='0';
                setTimeout(function(){s.style.display='none';},420);
            }
            var isPwa = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone;
            var alreadyShown = sessionStorage.getItem('splash_shown');
            if(!isPwa || alreadyShown){
                document.getElementById('pwa-splash').style.display='none';
            } else {
                sessionStorage.setItem('splash_shown','1');
                window.addEventListener('load', hideSplash);
                setTimeout(hideSplash, 3000);
            }
        })();
    </script>

    <!-- Loading Overlay Global -->
    <x-loading-overlay />

    <!-- Formulario oculto de cierre de sesión (usado por Dropdown, Menú Móvil y F10) -->
    <form id="ms-logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
        @csrf
    </form>

    <!-- App Shell estilo FADI -->
    <div class="ms-shell" id="pageWrapper" x-data>
        @include('layouts.tenant.header')

        <div class="ms-layout-body">
            @include('layouts.tenant.sidebar')

            <main class="ms-main-canvas">
                <div class="ms-content-wrapper">
                    {{ $slot }}
                </div>
            </main>
        </div>

        {{-- Navegación inferior móvil + Modal de Módulos --}}
        @include('layouts.tenant.mobile-nav')

        {{-- Modal de Atajos de Teclado --}}
        @include('layouts.tenant.shortcuts-modal')

        {{-- Overlays y Sidebars de MiSocio --}}
        @livewire('perfil-usuario')
        @livewire('tenant-selector')
    </div>

    {{-- Configuración global para misocio-ux.js --}}
    @php
        $misocioClientConfig = [
            'isTenantShell'    => true,
            'tenantId'         => currentTenantId(),
            'tenantColor'      => $themeColor,
            'pendingOpsUrl'    => route('api.operaciones-pendientes'),
            'pushSubscribeUrl' => route('api.push-subscriptions.store'),
            'vapidPublicKey'   => config('webpush.vapid.public_key') ?: '',
            'swipeRight'       => $swipeRight,
            'swipeLeft'        => $swipeLeft,
        ];
    @endphp
    <script>
        window.MISOCIO_CONFIG = @json($misocioClientConfig);
    </script>

    <!-- Dependencias JS -->
    <script src="{{ asset('assets/js/vendors/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('assets/js/vendors/bootstrap/dist/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/js/vendors/font-awesome/fontawesome-min.js') }}"></script>
    <script src="{{ asset('assets/js/chart/apex-chart/apex-chart.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('assets/js/custom.js') }}?v=3"></script>
    <script src="{{ asset('assets/js/misocio-ux.js') }}?v=6"></script>

    <script>
        // Alpine.js Store para el loading overlay global
        document.addEventListener('alpine:init', () => {
            Alpine.store('loading', {
                show: false,
                message: 'Cargando...',
                start(message = 'Cargando...') {
                    this.message = message;
                    this.show = true;
                },
                stop() {
                    this.show = false;
                    this.message = 'Cargando...';
                }
            });
        });

        // Restringir fechas futuras en inputs de fecha (respetando data-allow-future)
        (function () {
            const getToday = () => {
                const d = new Date();
                return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
            };

            function restrictFutureDates() {
                const today = getToday();
                document.querySelectorAll('input[type="date"]:not([data-allow-future])').forEach((input) => {
                    input.setAttribute('max', today);
                    if (input.value && input.value > today) {
                        input.value = today;
                    }
                    if (!input.dataset.maxDateRestricted) {
                        input.dataset.maxDateRestricted = 'true';
                        const enforce = function () {
                            const t = getToday();
                            this.setAttribute('max', t);
                            if (this.value > t) this.value = t;
                        };
                        input.addEventListener('input', enforce);
                        input.addEventListener('change', enforce);
                    }
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', restrictFutureDates);
            } else {
                restrictFutureDates();
            }

            document.addEventListener('livewire:init', () => {
                if (window.Livewire && Livewire.hook) {
                    Livewire.hook('morph.updated', () => setTimeout(restrictFutureDates, 60));
                }
            });
        })();
    </script>

    {{-- Mensajes flash de sesión convertidos en SweetAlert2 Toast --}}
    @if(session('success') || session('error') || session('warning') || session('info'))
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            @if(session('success')) window.misocioToast && window.misocioToast('success', @json(session('success'))); @endif
            @if(session('error'))   window.misocioToast && window.misocioToast('error', @json(session('error'))); @endif
            @if(session('warning')) window.misocioToast && window.misocioToast('warning', @json(session('warning'))); @endif
            @if(session('info'))    window.misocioToast && window.misocioToast('info', @json(session('info'))); @endif
        });
    </script>
    @endif

    @stack('scripts')

    <!-- PWA: Banner nueva versión disponible -->
    <div id="sw-update-banner" style="display:none;position:fixed;top:0;left:0;right:0;z-index:99999;
        background:var(--theme-default, #0d6efd);color:#fff;padding:10px 16px;
        align-items:center;justify-content:space-between;gap:12px;
        box-shadow:0 2px 12px rgba(0,0,0,0.25);font-family:inherit;">
        <div style="display:flex;align-items:center;gap:10px;">
            <span style="font-size:1.2rem;">🔄</span>
            <div>
                <div style="font-weight:700;font-size:.9rem;">Nueva versión disponible</div>
                <div style="font-size:.78rem;opacity:.9;">Actualiza para obtener las últimas mejoras</div>
            </div>
        </div>
        <button id="sw-update-btn" style="background:#fff;color:var(--theme-default, #0d6efd);border:none;border-radius:6px;
            padding:7px 16px;font-weight:700;cursor:pointer;font-size:.85rem;flex-shrink:0;">Actualizar</button>
    </div>

    <!-- PWA: Banner Instalación -->
    <div id="pwa-banner" style="display:none;position:fixed;bottom:0;left:0;right:0;z-index:99999;
        background:var(--theme-default, #1a472a);color:#fff;padding:12px 20px;
        align-items:center;justify-content:space-between;gap:12px;
        box-shadow:0 -2px 12px rgba(0,0,0,0.3);font-family:inherit;">
        <div style="display:flex;align-items:center;gap:10px;">
            <img src="/assets/images/icon-192.png" alt="MiSocio" style="width:36px;height:36px;border-radius:50%;object-fit:cover;">
            <div>
                <div style="font-weight:700;font-size:.95rem;">Instalar MiSocio</div>
                <div style="font-size:.78rem;opacity:.85;">Accede más rápido desde tu dispositivo</div>
            </div>
        </div>
        <div style="display:flex;gap:8px;flex-shrink:0;">
            <button id="pwa-install-btn" style="background:#fff;color:var(--theme-default, #1a472a);border:none;border-radius:6px;
                padding:8px 16px;font-weight:700;cursor:pointer;font-size:.85rem;">Instalar</button>
            <button id="pwa-dismiss-btn" style="background:transparent;color:#fff;border:1px solid rgba(255,255,255,.5);
                border-radius:6px;padding:8px 12px;cursor:pointer;font-size:.85rem;">✕</button>
        </div>
    </div>

    <script>
        if ('serviceWorker' in navigator) {
            let swReg;
            navigator.serviceWorker.register('/sw.js', { updateViaCache: 'none' }).then((reg) => {
                swReg = reg;
                reg.addEventListener('updatefound', () => {
                    const newWorker = reg.installing;
                    if (!newWorker) return;
                    newWorker.addEventListener('statechange', () => {
                        if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
                            const b = document.getElementById('sw-update-banner');
                            if (b) b.style.display = 'flex';
                        }
                    });
                });
                if (reg.waiting && navigator.serviceWorker.controller) {
                    const b = document.getElementById('sw-update-banner');
                    if (b) b.style.display = 'flex';
                }
                setInterval(() => reg.update(), 60 * 60 * 1000);
                document.addEventListener('visibilitychange', () => {
                    if (document.visibilityState === 'visible') reg.update();
                });
            }).catch(() => {});

            document.getElementById('sw-update-btn')?.addEventListener('click', () => {
                if (swReg && swReg.waiting) {
                    swReg.waiting.postMessage({ type: 'SKIP_WAITING' });
                }
            });

            navigator.serviceWorker.addEventListener('controllerchange', () => {
                window.location.reload();
            });
        }

        let deferredPrompt = null;
        const banner = document.getElementById('pwa-banner');
        const installBtn = document.getElementById('pwa-install-btn');
        const dismissBtn = document.getElementById('pwa-dismiss-btn');
        window.addEventListener('beforeinstallprompt', (e) => {
            if (localStorage.getItem('pwa-dismissed')) return;
            e.preventDefault();
            deferredPrompt = e;
            if (banner) banner.style.display = 'flex';
        });
        installBtn?.addEventListener('click', async () => {
            if (!deferredPrompt) return;
            deferredPrompt.prompt();
            await deferredPrompt.userChoice;
            deferredPrompt = null;
            if (banner) banner.style.display = 'none';
        });
        dismissBtn?.addEventListener('click', () => {
            if (banner) banner.style.display = 'none';
            localStorage.setItem('pwa-dismissed', '1');
        });
        window.addEventListener('appinstalled', () => {
            if (banner) banner.style.display = 'none';
        });
    </script>

    {{-- DS Printer: Protocolo print://job?data=... (UniversalJob v3, estándar FADI) --}}
    <script>
        window.lanzarDsPrintUri = function (uri) {
            if (!uri || typeof uri !== 'string') {
                console.error('DS Printer: URI inválida o vacía', uri);
                return false;
            }

            const MAX_URI_LENGTH = 24000;
            if (uri.length > MAX_URI_LENGTH) {
                console.error(`DS Printer: URI excede el límite recomendado (${uri.length} > ${MAX_URI_LENGTH})`);
                if (window.Swal) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Ticket demasiado grande',
                        text: `El tamaño de la impresión (${uri.length} caracteres) supera el límite recomendado de 24.000 caracteres para el protocolo print://.`,
                        confirmButtonText: 'Entendido',
                        customClass: { container: 'swal2-above-overlay' },
                    });
                }
                return false;
            }

            try {
                const link = document.createElement('a');
                link.href = uri;
                link.style.display = 'none';
                document.body.appendChild(link);
                link.click();
                setTimeout(() => {
                    if (link.parentNode) link.parentNode.removeChild(link);
                }, 1000);
                return true;
            } catch (err) {
                console.warn('DS Printer: fallback a window.location.href', err);
                window.location.href = uri;
                return true;
            }
        };

        (function () {
            if (window.__msDsPrinterBound) return;
            window.__msDsPrinterBound = true;

            let _dsPrintChain = Promise.resolve();

            const handleDsPrintEvent = (rawDetail) => {
                const detail = Array.isArray(rawDetail) ? (rawDetail[0] || {}) : (rawDetail || {});
                const uris = Array.isArray(detail.uris)
                    ? detail.uris
                    : (detail.uri ? [detail.uri] : []);

                if (uris.length === 0) {
                    console.warn('DS Printer: evento recibido sin URI print://job?data=...', detail);
                    return;
                }

                uris.forEach((jobUri, index) => {
                    _dsPrintChain = _dsPrintChain.then(async () => {
                        const ok = window.lanzarDsPrintUri(jobUri);
                        if (ok && index === 0 && detail.successMsg && window.misocioToast) {
                            window.misocioToast('success', detail.successMsg, 2400);
                        }
                        if (uris.length > 1 && index < uris.length - 1) {
                            await new Promise((r) => setTimeout(r, 600));
                        }
                    });
                });
            };

            window.addEventListener('print-agent', (e) => handleDsPrintEvent(e.detail));
            window.addEventListener('ds-print', (e) => handleDsPrintEvent(e.detail));
            window.addEventListener('enviar-a-agente', (e) => {
                if (e.detail && (e.detail.uri || e.detail.uris)) {
                    handleDsPrintEvent(e.detail);
                }
            });
        })();
    </script>
</body>

</html>
