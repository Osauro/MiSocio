<?php

namespace App\Livewire;

use App\Models\Categoria;
use App\Models\TenantConfig;
use App\Traits\RequiresTenant;
use App\Traits\SweetAlertTrait;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class Config extends Component
{
    use SweetAlertTrait, RequiresTenant, WithFileUploads;

    public $activeTab = 'general';

    // General - Tienda
    public $nombre_tienda;
    public $direccion;
    public $telefono;
    public $email;
    public $nit;

    // General - Propietario
    public $propietario_nombre;
    public $propietario_celular_prefijo = '591';
    public $propietario_celular;

    // General - Otros
    public $sueldo_base;

    // Impresión
    public $impresora_nombre;
    public $impresora_tipo;
    public $papel_tamano;
    public $papel_copias;
    public $corte_automatico;
    public $abrir_cajon;
    public $sonido_apertura;
    public $ancho_caracteres;
    public $impresion_auto_venta;
    public $impresion_auto_prestamo;
    public $impresion_auto_inventario;
    public $impresion_auto_compra;
    public $print_agent_secret_key;
    public $mostrar_logo;

    // Impresora/papel y opciones DS Printer UniversalJob v3 por módulo
    public $impresora_ventas;
    public $papel_tamano_ventas = '80mm';
    public $logo_ventas = true;
    public $qr_ventas = true;
    public $qr_url_ventas = '';
    public $footer_ventas = true;

    public $impresora_prestamos;
    public $papel_tamano_prestamos = '80mm';
    public $logo_prestamos = true;
    public $qr_prestamos = false;
    public $qr_url_prestamos = '';
    public $footer_prestamos = true;

    public $impresora_inventario;
    public $papel_tamano_inventario = '80mm';
    public $logo_inventario = false;
    public $qr_inventario = false;
    public $qr_url_inventario = '';
    public $footer_inventario = true;

    public $impresora_compras;
    public $papel_tamano_compras = '80mm';
    public $logo_compras = true;
    public $qr_compras = false;
    public $qr_url_compras = '';
    public $footer_compras = true;

    // Impresión - footer
    public $ticket_footer_texto;

    // WhatsApp API (legacy Meta)
    public $whatsapp_token;
    public $whatsapp_phone_id;
    public $whatsapp_enabled;

    // Ubicación tienda
    public $latitud;
    public $longitud;

    // Green API
    public $greenapi_notif_ventas;
    public $greenapi_group_ventas;
    public $greenapi_group_ventas_nombre;
    public $greenapi_notif_credito;
    public $greenapi_notif_pago_credito;
    public $greenapi_notif_prestamo;
    public $greenapi_notif_devolucion_prestamo;
    public $greenapi_notif_vencimiento_prestamo;

    // Préstamos
    public $prestamos_enabled;
    public $prestamos_categoria_id;

    // Hospedajes
    public $hospedajes_enabled;

    // Compras
    public $compras_enabled;

    // Ventas
    public $ventas_enabled;
    public $ventas_solo_unidad;
    public $ventas_iniciar_unidad;

    // Inventario
    public $inventario_items;

    // Facebook API
    public $facebook_page_id;
    public $facebook_access_token;
    public $facebook_enabled;

    // Importación
    public $formato_importacion;
    public $archivo_importacion;

    protected function rules()
    {
        return [
            // General - Tienda
            'nombre_tienda' => 'nullable|string|max:255',
            'direccion' => 'nullable|string|max:500',
            'telefono' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'nit' => 'nullable|string|max:50',
            // General - Propietario
            'propietario_nombre' => 'nullable|string|max:255',
            'propietario_celular_prefijo' => 'nullable|string|max:10',
            'propietario_celular' => 'nullable|string|max:50',
            // General - Otros
            'sueldo_base' => 'nullable|numeric|min:0',
            // Impresión
            'impresora_nombre' => 'nullable|string|max:255',
            'impresora_tipo' => 'required|in:termica,laser,inyeccion',
            'papel_tamano' => 'required|in:58mm,80mm,carta,media-carta',
            'papel_copias' => 'required|integer|min:1|max:5',
            'corte_automatico' => 'boolean',
            'abrir_cajon' => 'boolean',
            'sonido_apertura' => 'boolean',
            'ancho_caracteres' => 'nullable|integer|min:32|max:80',
            // WhatsApp
            'whatsapp_token' => 'nullable|string|max:500',
            'whatsapp_phone_id' => 'nullable|string|max:100',
            'whatsapp_enabled' => 'boolean',
            // Facebook
            'facebook_page_id' => 'nullable|string|max:100',
            'facebook_access_token' => 'nullable|string|max:500',
            'facebook_enabled' => 'boolean',
            // Préstamos
            'prestamos_enabled' => 'boolean',
            'prestamos_categoria_id' => 'nullable|integer|exists:categorias,id',
            // Hospedajes
            'hospedajes_enabled' => 'boolean',
            // Compras
            'compras_enabled' => 'boolean',
            // Ventas
            'ventas_enabled' => 'boolean',
            'ventas_solo_unidad' => 'boolean',
            'ventas_iniciar_unidad' => 'boolean',
            // Importación
            'formato_importacion' => 'required|in:excel,csv,json',
        ];
    }

    public function mount()
    {
        $savedTab = $_COOKIE['config_active_tab'] ?? null;
        $allowed = ['general', 'impresion', 'whatsapp', 'modulos', 'importacion'];
        if ($savedTab && in_array($savedTab, $allowed)) {
            $this->activeTab = $savedTab;
        }

        $this->cargarConfiguracion();
    }

    public function cargarConfiguracion()
    {
        $config = TenantConfig::getOrCreateForTenant($this->getTenantId());

        // General - Tienda
        // Si no hay nombre en config, cargar desde el tenant
        $this->nombre_tienda = $config->nombre_tienda ?: currentTenant()?->name;
        $this->direccion = $config->direccion;
        $this->telefono = $config->telefono;
        $this->email = $config->email;
        $this->nit = $config->nit;

        // General - Propietario
        $this->propietario_nombre = $config->propietario_nombre;
        $this->propietario_celular_prefijo = $config->propietario_celular_prefijo ?? '591';
        $this->propietario_celular = $config->propietario_celular;

        // General - Otros
        $this->sueldo_base = $config->sueldo_base;

        // Impresión
        $this->impresora_nombre = $config->impresora_nombre;
        $this->impresora_tipo = $config->impresora_tipo;
        $this->papel_tamano = $config->papel_tamano;
        $this->papel_copias = $config->papel_copias;
        $this->corte_automatico = $config->corte_automatico ?? true;
        $this->abrir_cajon = $config->abrir_cajon ?? false;
        $this->sonido_apertura = $config->sonido_apertura ?? false;
        $this->ancho_caracteres = $config->ancho_caracteres ?? 48;
        $this->impresion_auto_venta = $config->impresion_auto_venta ?? false;
        $this->impresion_auto_prestamo = $config->impresion_auto_prestamo ?? false;
        $this->impresion_auto_inventario = $config->impresion_auto_inventario ?? false;
        $this->impresion_auto_compra = $config->impresion_auto_compra ?? false;
        $this->print_agent_secret_key = $config->print_agent_secret_key ?? '';
        $this->mostrar_logo = $config->mostrar_logo ?? true;
        $this->ticket_footer_texto = $config->ticket_footer_texto ?? '';
        // Por módulo (DS Printer UniversalJob v3)
        $this->impresora_ventas        = $config->impresora_ventas;
        $this->papel_tamano_ventas     = $config->papel_tamano_ventas ?? '80mm';
        $this->logo_ventas             = $config->logo_ventas ?? true;
        $this->qr_ventas               = $config->qr_ventas ?? true;
        $this->qr_url_ventas           = $config->qr_url_ventas ?? '';
        $this->footer_ventas           = $config->footer_ventas ?? true;

        $this->impresora_prestamos     = $config->impresora_prestamos;
        $this->papel_tamano_prestamos  = $config->papel_tamano_prestamos ?? '80mm';
        $this->logo_prestamos          = $config->logo_prestamos ?? true;
        $this->qr_prestamos            = $config->qr_prestamos ?? false;
        $this->qr_url_prestamos        = $config->qr_url_prestamos ?? '';
        $this->footer_prestamos        = $config->footer_prestamos ?? true;

        $this->impresora_inventario    = $config->impresora_inventario;
        $this->papel_tamano_inventario = $config->papel_tamano_inventario ?? '80mm';
        $this->logo_inventario         = $config->logo_inventario ?? false;
        $this->qr_inventario           = $config->qr_inventario ?? false;
        $this->qr_url_inventario       = $config->qr_url_inventario ?? '';
        $this->footer_inventario       = $config->footer_inventario ?? true;

        $this->impresora_compras       = $config->impresora_compras;
        $this->papel_tamano_compras    = $config->papel_tamano_compras ?? '80mm';
        $this->logo_compras            = $config->logo_compras ?? true;
        $this->qr_compras              = $config->qr_compras ?? false;
        $this->qr_url_compras          = $config->qr_url_compras ?? '';
        $this->footer_compras          = $config->footer_compras ?? true;

        // WhatsApp
        $this->whatsapp_token = $config->whatsapp_token;
        $this->whatsapp_phone_id = $config->whatsapp_phone_id;
        $this->whatsapp_enabled = $config->whatsapp_enabled;
        $this->latitud  = $config->latitud;
        $this->longitud = $config->longitud;
        $this->greenapi_notif_ventas = $config->greenapi_notif_ventas ?? false;
        $this->greenapi_group_ventas = $config->greenapi_group_ventas;
        $this->greenapi_group_ventas_nombre = $config->greenapi_group_ventas_nombre;
        $this->greenapi_notif_credito = $config->greenapi_notif_credito ?? false;
        $this->greenapi_notif_pago_credito = $config->greenapi_notif_pago_credito ?? false;
        $this->greenapi_notif_prestamo = $config->greenapi_notif_prestamo ?? false;
        $this->greenapi_notif_devolucion_prestamo = $config->greenapi_notif_devolucion_prestamo ?? false;
        $this->greenapi_notif_vencimiento_prestamo = $config->greenapi_notif_vencimiento_prestamo ?? false;

        // Préstamos
        $this->prestamos_enabled = $config->prestamos_enabled ?? true;
        $this->prestamos_categoria_id = $config->prestamos_categoria_id;

        // Hospedajes
        $this->hospedajes_enabled = $config->hospedajes_enabled ?? false;

        // Compras
        $this->compras_enabled = $config->compras_enabled ?? true;

        // Ventas
        $this->ventas_enabled = $config->ventas_enabled ?? true;
        $this->ventas_solo_unidad = $config->ventas_solo_unidad ?? false;
        $this->ventas_iniciar_unidad = $config->ventas_iniciar_unidad ?? false;

        // Inventario
        $this->inventario_items = $config->inventario_items ?? 0;

        // Facebook
        $this->facebook_page_id = $config->facebook_page_id;
        $this->facebook_access_token = $config->facebook_access_token;
        $this->facebook_enabled = $config->facebook_enabled;

        // Importación
        $this->formato_importacion = $config->formato_importacion;
    }

    public function setTab($tab)
    {
        $allowed = ['general', 'impresion', 'whatsapp', 'modulos', 'importacion'];
        if (in_array($tab, $allowed)) {
            $this->activeTab = $tab;
        }
    }

    public function guardarGeneral()
    {
        $this->validate([
            'nombre_tienda' => 'nullable|string|max:255',
            'direccion' => 'nullable|string|max:500',
            'telefono' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'nit' => 'nullable|string|max:50',
            'propietario_nombre' => 'nullable|string|max:255',
            'propietario_celular_prefijo' => 'nullable|string|max:10',
            'propietario_celular' => 'nullable|string|max:50',
            'sueldo_base' => 'nullable|numeric|min:0',
        ]);

        $config = TenantConfig::getOrCreateForTenant($this->getTenantId());

        $config->update([
            'nombre_tienda' => $this->nombre_tienda,
            'direccion' => $this->direccion,
            'latitud'   => $this->latitud,
            'longitud'  => $this->longitud,
            'telefono' => $this->telefono,
            'email' => $this->email,
            'nit' => $this->nit,
            'propietario_nombre' => $this->propietario_nombre,
            'propietario_celular_prefijo' => $this->propietario_celular_prefijo ?: '591',
            'propietario_celular' => $this->propietario_celular,
            'sueldo_base' => $this->sueldo_base ?? 0,
        ]);

        // Actualizar nombre del tenant si cambió
        if ($this->nombre_tienda) {
            $tenant = currentTenant();
            if ($tenant && $tenant->name !== $this->nombre_tienda) {
                $tenant->update(['name' => $this->nombre_tienda]);
            }
        }

        $this->toast('success', 'Configuración guardada');
    }

    public function updatedNuevoLogo()
    {
        // Eliminado — subida de logo removida
    }

    public function guardarImpresion()
    {
        $this->validate([
            'impresora_nombre'          => 'nullable|string|max:100',
            'papel_tamano'              => 'required|in:58mm,80mm',
            'impresion_auto_venta'      => 'boolean',
            'impresion_auto_prestamo'   => 'boolean',
            'impresion_auto_inventario' => 'boolean',
            'impresion_auto_compra'     => 'boolean',
            'ticket_footer_texto'       => 'nullable|string|max:255',
            'propietario_nombre'        => 'nullable|string|max:255',
            'propietario_celular'       => 'nullable|string|max:50',
            // Ventas
            'impresora_ventas'          => 'nullable|string|max:100',
            'papel_tamano_ventas'       => 'required|in:58mm,80mm',
            'logo_ventas'               => 'boolean',
            'qr_ventas'                 => 'boolean',
            'qr_url_ventas'             => 'nullable|string|max:500',
            'footer_ventas'             => 'boolean',
            // Compras
            'impresora_compras'         => 'nullable|string|max:100',
            'papel_tamano_compras'      => 'required|in:58mm,80mm',
            'logo_compras'              => 'boolean',
            'qr_compras'                => 'boolean',
            'qr_url_compras'            => 'nullable|string|max:500',
            'footer_compras'            => 'boolean',
            // Préstamos
            'impresora_prestamos'       => 'nullable|string|max:100',
            'papel_tamano_prestamos'    => 'required|in:58mm,80mm',
            'logo_prestamos'            => 'boolean',
            'qr_prestamos'              => 'boolean',
            'qr_url_prestamos'          => 'nullable|string|max:500',
            'footer_prestamos'          => 'boolean',
            // Inventario
            'impresora_inventario'      => 'nullable|string|max:100',
            'papel_tamano_inventario'   => 'required|in:58mm,80mm',
            'logo_inventario'           => 'boolean',
            'qr_inventario'             => 'boolean',
            'qr_url_inventario'         => 'nullable|string|max:500',
            'footer_inventario'         => 'boolean',
        ]);

        $config = TenantConfig::getOrCreateForTenant($this->getTenantId());
        $config->update([
            'impresora_nombre'          => trim((string) ($this->impresora_nombre ?? '')) ?: null,
            'papel_tamano'              => $this->papel_tamano ?: '80mm',
            'ancho_caracteres'          => $this->papel_tamano === '58mm' ? 32 : 48,
            'mostrar_logo'              => (bool) ($this->logo_ventas ?? true),
            'ticket_footer_texto'       => trim((string) ($this->ticket_footer_texto ?? '')) ?: null,
            'propietario_nombre'        => trim((string) ($this->propietario_nombre ?? '')) ?: null,
            'propietario_celular'       => trim((string) ($this->propietario_celular ?? '')) ?: null,
            'impresion_auto_venta'      => (bool) ($this->impresion_auto_venta ?? false),
            'impresion_auto_prestamo'   => (bool) ($this->impresion_auto_prestamo ?? false),
            'impresion_auto_inventario' => (bool) ($this->impresion_auto_inventario ?? false),
            'impresion_auto_compra'     => (bool) ($this->impresion_auto_compra ?? false),
            // Por módulo DS Printer v3
            'impresora_ventas'          => trim((string) ($this->impresora_ventas ?? '')) ?: null,
            'papel_tamano_ventas'       => $this->papel_tamano_ventas ?? '80mm',
            'logo_ventas'               => (bool) ($this->logo_ventas ?? true),
            'qr_ventas'                 => (bool) ($this->qr_ventas ?? true),
            'qr_url_ventas'             => trim((string) ($this->qr_url_ventas ?? '')) ?: null,
            'footer_ventas'             => (bool) ($this->footer_ventas ?? true),

            'impresora_compras'         => trim((string) ($this->impresora_compras ?? '')) ?: null,
            'papel_tamano_compras'      => $this->papel_tamano_compras ?? '80mm',
            'logo_compras'              => (bool) ($this->logo_compras ?? true),
            'qr_compras'                => (bool) ($this->qr_compras ?? false),
            'qr_url_compras'            => trim((string) ($this->qr_url_compras ?? '')) ?: null,
            'footer_compras'            => (bool) ($this->footer_compras ?? true),

            'impresora_prestamos'       => trim((string) ($this->impresora_prestamos ?? '')) ?: null,
            'papel_tamano_prestamos'    => $this->papel_tamano_prestamos ?? '80mm',
            'logo_prestamos'            => (bool) ($this->logo_prestamos ?? true),
            'qr_prestamos'              => (bool) ($this->qr_prestamos ?? false),
            'qr_url_prestamos'          => trim((string) ($this->qr_url_prestamos ?? '')) ?: null,
            'footer_prestamos'          => (bool) ($this->footer_prestamos ?? true),

            'impresora_inventario'      => trim((string) ($this->impresora_inventario ?? '')) ?: null,
            'papel_tamano_inventario'   => $this->papel_tamano_inventario ?? '80mm',
            'logo_inventario'           => (bool) ($this->logo_inventario ?? false),
            'qr_inventario'             => (bool) ($this->qr_inventario ?? false),
            'qr_url_inventario'         => trim((string) ($this->qr_url_inventario ?? '')) ?: null,
            'footer_inventario'         => (bool) ($this->footer_inventario ?? true),
        ]);

        $this->toast('success', 'Configuración de DS Printer guardada');
    }

    private function despacharDsPrint(array $built, string $successMsg): void
    {
        if (!empty($built['ok']) && !empty($built['uri'])) {
            $this->dispatch('print-agent',
                uri:        $built['uri'],
                printer:    $built['printer'] ?? '',
                paper:      $built['paper'] ?? '80mm',
                successMsg: $successMsg
            );
            return;
        }

        $this->alertError($built['error'] ?? 'No se pudo generar el trabajo de impresión para DS Printer.');
    }

    public function impresionPrueba(string $modulo = 'ventas')
    {
        $config = TenantConfig::getOrCreateForTenant($this->getTenantId());
        $built  = app(\App\Services\DsPrinterService::class)->buildJobPrueba($config, $modulo);
        $this->despacharDsPrint($built, 'Prueba enviada a DS Printer (' . strtoupper($modulo) . ')');
    }

    public function impresionPruebaLegacy()
    {
        $this->impresionPrueba('ventas');
    }

    public function imprimirUltimaVenta()
    {
        $tenantId = $this->getTenantId();
        $config   = TenantConfig::getOrCreateForTenant($tenantId);
        $svc      = app(\App\Services\DsPrinterService::class);

        $venta = \App\Models\Venta::with(['cliente', 'user', 'ventaItems.producto' => fn($q) => $q->withTrashed()])
            ->where('tenant_id', $tenantId)
            ->latest('id')
            ->first();

        if (!$venta) {
            $built = $svc->buildJobPrueba($config, 'ventas');
            $this->despacharDsPrint($built, 'No hay ventas aún — se envió un ticket de prueba de Ventas');
            return;
        }

        $built = $svc->buildJobVenta($venta, $config);
        $this->despacharDsPrint($built, 'Venta #' . ($venta->numero_folio ?? $venta->id) . ' enviada a DS Printer');
    }

    public function imprimirUltimaCompra()
    {
        $tenantId = $this->getTenantId();
        $config   = TenantConfig::getOrCreateForTenant($tenantId);
        $svc      = app(\App\Services\DsPrinterService::class);

        $compra = \App\Models\Compra::with(['proveedor', 'user', 'compraItems.producto' => fn($q) => $q->withTrashed()])
            ->where('tenant_id', $tenantId)
            ->latest('id')
            ->first();

        if (!$compra) {
            $built = $svc->buildJobPrueba($config, 'compras');
            $this->despacharDsPrint($built, 'No hay compras aún — se envió un ticket de prueba de Compras');
            return;
        }

        $built = $svc->buildJobCompra($compra, $config);
        $this->despacharDsPrint($built, 'Compra #' . ($compra->numero_folio ?? $compra->id) . ' enviada a DS Printer');
    }

    public function imprimirUltimoPrestamo()
    {
        $tenantId = $this->getTenantId();
        $config   = TenantConfig::getOrCreateForTenant($tenantId);
        $svc      = app(\App\Services\DsPrinterService::class);

        $prestamo = \App\Models\Prestamo::with(['cliente', 'user', 'prestamoItems.producto' => fn($q) => $q->withTrashed()])
            ->where('tenant_id', $tenantId)
            ->latest('id')
            ->first();

        if (!$prestamo) {
            $built = $svc->buildJobPrueba($config, 'prestamos');
            $this->despacharDsPrint($built, 'No hay préstamos aún — se envió un ticket de prueba de Préstamos');
            return;
        }

        $built = $svc->buildJobPrestamo($prestamo, $config);
        $this->despacharDsPrint($built, 'Préstamo #' . ($prestamo->numero_folio ?? $prestamo->id) . ' enviado a DS Printer');
    }

    public function imprimirUltimoInventario()
    {
        $tenantId = $this->getTenantId();
        $config   = TenantConfig::getOrCreateForTenant($tenantId);
        $svc      = app(\App\Services\DsPrinterService::class);

        $inventario = \App\Models\Inventario::with(['user', 'items.producto'])
            ->where('tenant_id', $tenantId)
            ->latest('id')
            ->first();

        if (!$inventario) {
            $built = $svc->buildJobPrueba($config, 'inventarios');
            $this->despacharDsPrint($built, 'No hay inventarios aún — se envió un ticket de prueba de Inventarios');
            return;
        }

        $built = $svc->buildJobInventario($inventario, $config);
        $this->despacharDsPrint($built, 'Inventario #' . ($inventario->numero_folio ?? $inventario->id) . ' enviado a DS Printer');
    }

    #[\Livewire\Attributes\Computed]
    public function greenApiConfigurado(): bool
    {
        return !empty(config('greenapi.instance_id')) && !empty(config('greenapi.api_token'));
    }

    public function toggleNotifVentas(): void
    {
        $config = TenantConfig::getOrCreateForTenant($this->getTenantId());

        if (!$this->greenapi_notif_ventas) {
            // OFF: solo desactivar, conservar datos del grupo
            $config->update(['greenapi_notif_ventas' => false]);
            $this->toast('success', 'Notificaciones de ventas desactivadas');
            return;
        }

        // ON: verificar si el grupo existe; si no, crearlo
        $svc      = app(\App\Services\GreenApiService::class);
        $tenantId = $this->getTenantId();
        $prefijo  = preg_replace('/\D/', '', $config->propietario_celular_prefijo ?? '591');

        $usuarios = \App\Models\Tenant::findOrFail($tenantId)
            ->users()
            ->whereNotNull('celular')
            ->where('celular', '!=', '')
            ->get();

        $groupChatId = $this->greenapi_group_ventas;

        // Verificar existencia con una sola llamada rápida
        $existe = $groupChatId && $svc->groupExists($groupChatId);

        if ($existe) {
            // Grupo activo: agregar miembros que falten
            foreach ($usuarios as $u) {
                try {
                    $svc->addGroupParticipant(
                        $groupChatId,
                        $prefijo . preg_replace('/\D/', '', $u->celular)
                    );
                } catch (\Throwable) {}
            }
        } else {
            // Grupo eliminado o nunca creado: crear uno nuevo
            $tienda    = $config->nombre_tienda ?: (currentTenant()?->name ?: 'Tienda');
            $groupName = $tienda . ' (T' . $tenantId . ')';
            $chatIds   = $usuarios
                ->map(fn($u) => $prefijo . preg_replace('/\D/', '', $u->celular) . '@c.us')
                ->unique()->values()->toArray();

            $result = $svc->createGroup($groupName, $chatIds);

            if ($result && !empty($result['chatId'])) {
                $groupChatId = $result['chatId'];
                $this->greenapi_group_ventas        = $groupChatId;
                $this->greenapi_group_ventas_nombre = $groupName;

                $config->update([
                    'greenapi_group_ventas'        => $groupChatId,
                    'greenapi_group_ventas_nombre' => $groupName,
                ]);

                // Mensaje de bienvenida
                $tiendaMsg = $config->nombre_tienda ?: 'MiSocio';
                $msg = "👋 *¡Hola, {$groupName}!*\n"
                     . "A partir de ahora, las notificaciones de ventas de *{$tiendaMsg}* serán enviadas a este grupo.\n"
                     . "Recibirás un mensaje por cada venta registrada. ✅";
                try { $svc->sendMessage($groupChatId, $msg); } catch (\Throwable) {}
            } else {
                $config->update(['greenapi_notif_ventas' => false]);
                $this->greenapi_notif_ventas = false;
                $this->toast('warning', 'No se pudo crear el grupo de WhatsApp. Verifica las credenciales de Green API.');
                return;
            }
        }

        $config->update(['greenapi_notif_ventas' => true]);
        $this->toast('success', 'Notificaciones de ventas activadas');
    }

    public function guardarWhatsApp()
    {
        $config = TenantConfig::getOrCreateForTenant($this->getTenantId());
        $config->update([
            'greenapi_notif_ventas'               => (bool) $this->greenapi_notif_ventas,
            'greenapi_notif_credito'              => (bool) $this->greenapi_notif_credito,
            'greenapi_notif_pago_credito'         => (bool) $this->greenapi_notif_pago_credito,
            'greenapi_notif_prestamo'             => (bool) $this->greenapi_notif_prestamo,
            'greenapi_notif_devolucion_prestamo'  => (bool) $this->greenapi_notif_devolucion_prestamo,
            'greenapi_notif_vencimiento_prestamo' => (bool) $this->greenapi_notif_vencimiento_prestamo,
        ]);

        $this->toast('success', 'Configuración guardada');
    }

    public function guardarFacebook()
    {
        $this->validate([
            'facebook_page_id' => 'nullable|string|max:100',
            'facebook_access_token' => 'nullable|string|max:500',
            'facebook_enabled' => 'boolean',
        ]);

        $config = TenantConfig::getOrCreateForTenant($this->getTenantId());
        $config->update([
            'facebook_page_id' => $this->facebook_page_id,
            'facebook_access_token' => $this->facebook_access_token,
            'facebook_enabled' => $this->facebook_enabled ?? false,
        ]);

        $this->toast('success', 'Facebook guardado');
    }

    public function guardarModulos()
    {
        $this->validate([
            'prestamos_enabled' => 'boolean',
            'prestamos_categoria_id' => 'nullable|integer|exists:categorias,id',
            'hospedajes_enabled' => 'boolean',
            'compras_enabled' => 'boolean',
            'ventas_enabled' => 'boolean',
            'ventas_solo_unidad' => 'boolean',
            'ventas_iniciar_unidad' => 'boolean',
            'inventario_items' => 'required|integer|min:0',
        ]);

        $config = TenantConfig::getOrCreateForTenant($this->getTenantId());
        $config->update([
            'prestamos_enabled'      => $this->prestamos_enabled ?? true,
            'prestamos_categoria_id' => $this->prestamos_categoria_id,
            'hospedajes_enabled'     => $this->hospedajes_enabled ?? false,
            'compras_enabled'        => $this->compras_enabled ?? true,
            'ventas_enabled'         => $this->ventas_enabled ?? true,
            'ventas_solo_unidad'     => $this->ventas_solo_unidad ?? false,
            'ventas_iniciar_unidad'  => $this->ventas_iniciar_unidad ?? false,
            'inventario_items'       => (int) ($this->inventario_items ?? 0),
        ]);

        $this->toast('success', 'Módulos guardados');
        $this->dispatch('recargar-pagina');
    }

    public function resetearTenant()
    {
        $tenantId = $this->getTenantId();

        \Illuminate\Support\Facades\DB::transaction(function () use ($tenantId) {
            // Obtener IDs de registros padre para borrar hijos sin tenant_id
            $ventaIds     = \Illuminate\Support\Facades\DB::table('ventas')->where('tenant_id', $tenantId)->pluck('id');
            $compraIds    = \Illuminate\Support\Facades\DB::table('compras')->where('tenant_id', $tenantId)->pluck('id');
            $prestamoIds  = \Illuminate\Support\Facades\DB::table('prestamos')->where('tenant_id', $tenantId)->pluck('id');
            $hospedajeIds = \Illuminate\Support\Facades\DB::table('hospedajes')->where('tenant_id', $tenantId)->pluck('id');
            $inventarioIds = \Illuminate\Support\Facades\DB::table('inventarios')->where('tenant_id', $tenantId)->pluck('id');

            // Borrar hijos primero
            if ($ventaIds->isNotEmpty()) {
                \Illuminate\Support\Facades\DB::table('venta_items')->whereIn('venta_id', $ventaIds)->delete();
            }
            if ($compraIds->isNotEmpty()) {
                \Illuminate\Support\Facades\DB::table('compra_items')->whereIn('compra_id', $compraIds)->delete();
            }
            if ($prestamoIds->isNotEmpty()) {
                \Illuminate\Support\Facades\DB::table('prestamo_items')->whereIn('prestamo_id', $prestamoIds)->delete();
            }
            if ($hospedajeIds->isNotEmpty()) {
                \Illuminate\Support\Facades\DB::table('hospedaje_habitaciones')->whereIn('hospedaje_id', $hospedajeIds)->delete();
            }
            if ($inventarioIds->isNotEmpty()) {
                \Illuminate\Support\Facades\DB::table('inventario_items')->whereIn('inventario_id', $inventarioIds)->delete();
            }

            // Borrar padres
            \Illuminate\Support\Facades\DB::table('ventas')->where('tenant_id', $tenantId)->delete();
            \Illuminate\Support\Facades\DB::table('compras')->where('tenant_id', $tenantId)->delete();
            \Illuminate\Support\Facades\DB::table('prestamos')->where('tenant_id', $tenantId)->delete();
            \Illuminate\Support\Facades\DB::table('hospedajes')->where('tenant_id', $tenantId)->delete();
            \Illuminate\Support\Facades\DB::table('inventarios')->where('tenant_id', $tenantId)->delete();
            \Illuminate\Support\Facades\DB::table('movimientos')->where('tenant_id', $tenantId)->delete();
            \Illuminate\Support\Facades\DB::table('kardex')->where('tenant_id', $tenantId)->delete();
        });

        $this->dispatch('datos-reseteados');
    }

    public function resetearStock()
    {
        $tenantId = $this->getTenantId();

        \App\Models\Producto::where('tenant_id', $tenantId)->update(['stock' => 0]);

        $this->dispatch('stock-reseteado');
    }

    public function guardarImportacion()
    {
        $this->validate([
            'formato_importacion' => 'required|in:excel,csv,json',
        ]);

        $config = TenantConfig::getOrCreateForTenant($this->getTenantId());
        $config->update([
            'formato_importacion' => $this->formato_importacion,
        ]);

        $this->toast('success', 'Importación guardada');
    }

    public function iniciarServicioPrinter()
    {
        $printerPath = 'C:\\PrinterFADI';
        $vbsFile = $printerPath . '\\servicio_oculto.vbs';
        $batFile = $printerPath . '\\printerStart.bat';

        // Verificar si existe el directorio
        if (!is_dir($printerPath)) {
            return $this->alertError('El servicio PrinterFADI no está instalado en ' . $printerPath);
        }

        // Verificar si el servicio ya está corriendo en el puerto 1013
        $command = 'netstat -ano | findstr ":1013" | findstr "LISTENING"';
        exec($command, $output, $returnCode);

        if ($returnCode === 0 && count($output) > 0) {
            // El servicio ya está corriendo, abrir el navegador
            $url = 'http://localhost:1013';
            if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                pclose(popen('start "" "' . $url . '"', 'r'));
            }
            return $this->alertSuccess('El servicio ya está en ejecución. Abriendo navegador...');
        }

        // Intentar ejecutar el VBS (preferido porque es silencioso)
        if (file_exists($vbsFile)) {
            try {
                // Ejecutar el VBS en segundo plano usando wscript
                $command = 'wscript.exe "' . $vbsFile . '"';
                pclose(popen($command, 'r'));

                // Esperar 3 segundos y abrir navegador
                sleep(3);
                $url = 'http://localhost:1013';
                if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                    pclose(popen('start "" "' . $url . '"', 'r'));
                }

                return $this->alertSuccess('Servicio PrinterFADI iniciado correctamente. Abriendo navegador...');
            } catch (\Exception $e) {
                // Si falla, intentar con el BAT
            }
        }

        // Intentar con el BAT si el VBS no existe o falló
        if (file_exists($batFile)) {
            try {
                $command = 'start /MIN "" "' . $batFile . '"';
                pclose(popen($command, 'r'));

                // Esperar 3 segundos y abrir navegador
                sleep(3);
                $url = 'http://localhost:1013';
                if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                    pclose(popen('start "" "' . $url . '"', 'r'));
                }

                return $this->alertSuccess('Servicio PrinterFADI iniciado correctamente. Abriendo navegador...');
            } catch (\Exception $e) {
                return $this->alertError('Error al iniciar el servicio: ' . $e->getMessage());
            }
        }

        return $this->alertError('No se encontró el archivo de inicio del servicio en ' . $printerPath);
    }

    public function verificarServicioImpresion()
    {
        $baseUrl = rtrim(config('print_agent.base_url', 'http://localhost:9876'), '/');
        $connected = false;
        $version   = '';

        try {
            $ch = curl_init($baseUrl . '/health');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 3);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json']);

            $response  = curl_exec($ch);
            $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);

            if ($httpCode >= 200 && $httpCode < 400) {
                $connected = true;
                if ($response) {
                    $data = json_decode($response, true);
                    $version = $data['version'] ?? '';
                }
            }
        } catch (\Throwable $e) {
            \Log::warning('PrintAgent: error verificando servicio: ' . $e->getMessage());
        }

        // Fallback: verificar si el puerto está abierto
        if (!$connected) {
            $parsed = parse_url($baseUrl);
            $host   = $parsed['host'] ?? '127.0.0.1';
            $port   = $parsed['port'] ?? 9876;
            try {
                $socket = @fsockopen($host, $port, $errno, $errstr, 2);
                if ($socket) {
                    fclose($socket);
                    $connected = true;
                }
            } catch (\Throwable $e) {
                // sin conexión
            }
        }

        $this->dispatch('printer-status', connected: $connected, version: $version);
    }

    public function render()
    {
        $categorias     = Categoria::orderBy('nombre')->get();
        $printAgentUrl  = rtrim(config('print_agent.base_url', 'http://localhost:9876'), '/');
        return view('livewire.config', compact('categorias', 'printAgentUrl'));
    }
}
