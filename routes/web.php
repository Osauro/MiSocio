<?php

use App\Http\Controllers\OperacionesPendientesController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\QuickOperationController;
use App\Http\Controllers\TicketController;
use App\Livewire\Categorias;
use App\Livewire\Clientes;
use App\Livewire\Compra;
use App\Livewire\Compras;
use App\Livewire\Config;
use App\Livewire\Habitaciones;
use App\Livewire\Hospedajes;
use App\Livewire\Inventario;
use App\Livewire\Inventarios;
use App\Livewire\CrearTenant;
use App\Livewire\HomeLandlord;
use App\Livewire\HomeTenant;
use App\Livewire\Kardex;
use App\Livewire\Landlord\PagosManager;
use App\Livewire\Landlord\TenantsManager;
use App\Livewire\Modalidades;
use App\Livewire\Movimientos;
use App\Livewire\Prestamo;
use App\Livewire\Prestamos;
use App\Livewire\Productos;
use App\Livewire\Suscripcion;
use App\Livewire\TiposHabitacion;
use App\Livewire\Tutoriales;
use App\Livewire\Usuarios;
use App\Livewire\Venta;
use App\Livewire\Ventas;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $planes = \App\Models\PlanSuscripcion::where('activo', true)->orderBy('orden')->get();
    return view('welcome', compact('planes'));
});

// Manifest PWA dinámico (color según tenant activo o parámetro ?theme=1..10)
Route::get('/manifest.json', function () {
    $themeParam = request()->integer('theme');
    $color = ($themeParam >= 1 && $themeParam <= 10)
        ? getThemeColor($themeParam)
        : getThemeColor();

    return response()->json([
        'name'            => 'MiSocio',
        'short_name'      => 'MiSocio',
        'description'     => 'Sistema de gestión para tu negocio',
        'start_url'       => '/ventas',
        'scope'           => '/',
        'display'         => 'standalone',
        'orientation'     => 'portrait-primary',
        'background_color'=> $color,
        'theme_color'     => $color,
        'handle_links'    => 'preferred',
        'prefer_related_applications' => false,
        'icons'           => [
            ['src' => '/assets/images/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => '/assets/images/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => '/assets/images/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
        ],
        'shortcuts' => [
            ['name' => 'Nueva Venta', 'url' => '/crear-venta', 'description' => 'Ir a nueva venta'],
            ['name' => 'Dashboard',   'url' => '/dashboard', 'description' => 'Ir al dashboard'],
        ],
    ])
        ->header('Content-Type', 'application/manifest+json')
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
});

// SEO: Sitemap XML dinámico
Route::get('/sitemap.xml', function () {
    $base = rtrim(config('app.url'), '/');
    $urls = [
        ['loc' => $base . '/',          'changefreq' => 'weekly',  'priority' => '1.0'],
        ['loc' => $base . '/login',     'changefreq' => 'monthly', 'priority' => '0.7'],
        ['loc' => $base . '/register',  'changefreq' => 'monthly', 'priority' => '0.8'],
    ];
    return response()
        ->view('sitemap', compact('urls'))
        ->header('Content-Type', 'application/xml');
});



Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Crear tienda - Accesible sin tener un tenant (para crear el primero)
    Route::livewire('crear-tienda', CrearTenant::class)->name('suscripcion.create');

    // Suscripciones Web Push VAPID (Android PWA / Windows Desktop)
    Route::post('/api/push-subscriptions', [PushSubscriptionController::class, 'store'])->name('api.push-subscriptions.store');
    Route::delete('/api/push-subscriptions', [PushSubscriptionController::class, 'destroy'])->name('api.push-subscriptions.destroy');
});

// Rutas que requieren autenticación Y tenant activo (no vencido)
Route::middleware(['auth', 'tenant', 'tenant.active'])->group(function () {
    // Pantalla de bloqueo para operadores cuando el tenant está vencido
    Route::view('tenant-expirado', 'tenant-expirado')->name('tenant.expirado');
    // Ventas - Todos los usuarios pueden acceder
    Route::livewire('ventas', Ventas::class)->name('ventas');

    // Videotutoriales - Todos los usuarios pueden acceder
    Route::livewire('tutoriales', Tutoriales::class)->name('tutoriales');

    // Crear/Editar Venta - Todos los usuarios pueden acceder
    Route::get('crear-venta', [QuickOperationController::class, 'crearVenta'])->name('ventas.crear');
    Route::livewire('venta/{ventaId}', Venta::class)->name('venta');

    // Crear/Editar Préstamo - Todos los usuarios pueden acceder
    Route::get('crear-prestamo', [QuickOperationController::class, 'crearPrestamo'])->name('prestamos.crear');
    Route::livewire('prestamo/{prestamoId}', Prestamo::class)->name('prestamo');

    // Kardex - Todos los usuarios pueden ver
    Route::livewire('kardex', Kardex::class)->name('kardex');

    // Inventarios - Todos los usuarios pueden hacer inventarios
    Route::livewire('inventarios', Inventarios::class)->name('inventarios');
    Route::livewire('inventario/{inventarioId}', Inventario::class)->name('inventario');

    Route::livewire('movimientos', Movimientos::class)->name('movimientos');

    // Compras - Todos pueden ver; operadores solo pueden importar por QR
    Route::get('crear-compra', [QuickOperationController::class, 'crearCompra'])->name('compras.crear');
    Route::livewire('compras', Compras::class)->name('compras');
    Route::livewire('compra/{compraId}', Compra::class)->name('compra');

    // Monitor de operaciones pendientes (> 5 min) para alertas nativas
    Route::get('/api/operaciones-pendientes', [OperacionesPendientesController::class, 'index'])
        ->name('api.operaciones-pendientes');

    // Tickets
    Route::get('ticket/venta/{ventaId}', [TicketController::class, 'ventaHtml'])->name('ticket.venta');
    Route::get('ticket/venta/{ventaId}/pdf', [TicketController::class, 'venta'])->name('ticket.venta.pdf');
    Route::get('ticket/prestamo/{prestamoId}', [TicketController::class, 'prestamoHtml'])->name('ticket.prestamo');
    Route::get('ticket/prestamo/{prestamoId}/pdf', [TicketController::class, 'prestamo'])->name('ticket.prestamo.pdf');
    Route::get('inventario/{inventarioId}/pdf', [TicketController::class, 'inventario'])->name('inventario.pdf');

    // Ruta de debug temporal - Solo para desarrollo
    Route::get('debug-user', function () {
        return view('debug-user');
    })->name('debug');
});

// Rutas de administración del tenant - Solo Landlord y Tenant Admin
Route::middleware(['auth', 'tenant', 'tenant.active', 'tenant.manage'])->group(function () {
    // Dashboard - Solo administradores
    Route::livewire('dashboard', HomeTenant::class)->name('dashboard');

    // Gestión de recursos
    Route::livewire('productos', Productos::class)->name('productos');
    Route::livewire('categorias', Categorias::class)->name('categorias');
    Route::livewire('clientes', Clientes::class)->name('clientes');
    Route::livewire('usuarios', Usuarios::class)->name('usuarios');

    // Préstamos - Solo administradores
    Route::livewire('prestamos', Prestamos::class)->name('prestamos');

    // Hospedajes - Solo administradores (si módulo habilitado)
    Route::livewire('habitaciones', Habitaciones::class)->name('habitaciones');
    Route::livewire('hospedajes', Hospedajes::class)->name('hospedajes');
    Route::livewire('tipos-habitacion', TiposHabitacion::class)->name('tipos-habitacion');
    Route::livewire('modalidades', Modalidades::class)->name('modalidades');

    // Configuración del sistema - Solo administradores
    Route::livewire('config', Config::class)->name('config');

    // Descargar instalador de impresora - DESHABILITADO: Ahora se descarga desde https://fadi.com.bo
    // Route::get('descargar/printer-install', function () {
    //     $filePath = public_path('printerInstall.bat');
    //     if (!file_exists($filePath)) {
    //         abort(404, 'Archivo de instalación no encontrado');
    //     }
    //     return response()->download($filePath, 'printerInstall.bat', [
    //         'Content-Type' => 'application/octet-stream',
    //     ]);
    // })->name('printer.install.download');

    // Suscripción - Solo administradores
    Route::livewire('suscripcion', Suscripcion::class)->name('suscripcion');
});

// Rutas para landlord - Solo Landlords
Route::middleware(['auth', 'landlord'])->prefix('admin')->group(function () {
    Route::livewire('dashboard', HomeLandlord::class)->name('admin.dashboard');
    Route::livewire('tenants', TenantsManager::class)->name('admin.tenants');
    Route::livewire('planes', \App\Livewire\Landlord\PlanesSuscripcion::class)->name('admin.planes');
    Route::livewire('pagos', PagosManager::class)->name('admin.pagos');
    Route::livewire('galeria', \App\Livewire\Landlord\GaleriaManager::class)->name('admin.galeria');
});

require __DIR__.'/auth.php';
