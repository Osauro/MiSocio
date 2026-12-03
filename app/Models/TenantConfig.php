<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantConfig extends Model
{
    protected $fillable = [
        'tenant_id',
        // General
        'sueldo_base',
        'ip_local',
        // Tienda
        'nombre_tienda',
        'direccion',
        'latitud',
        'longitud',
        'telefono',
        'email',
        'nit',
        // Propietario
        'propietario_nombre',
        'propietario_celular_prefijo',
        'propietario_celular',
        // Logo
        'logo',
        // Impresión
        'impresora_nombre',
        'impresora_tipo',
        'papel_tamano',
        'papel_copias',
        'corte_automatico',
        'abrir_cajon',
        'sonido_apertura',
        'ancho_caracteres',
        'impresion_auto_venta',
        'impresion_auto_prestamo',
        'impresion_auto_inventario',
        'impresion_auto_compra',
        // Impresora/papel y opciones DS Printer v3 por módulo
        'impresora_ventas',    'papel_tamano_ventas',    'logo_ventas',     'qr_ventas',     'qr_url_ventas',     'footer_ventas',
        'impresora_prestamos', 'papel_tamano_prestamos', 'logo_prestamos',  'qr_prestamos',  'qr_url_prestamos',  'footer_prestamos',
        'impresora_inventario','papel_tamano_inventario','logo_inventario', 'qr_inventario', 'qr_url_inventario', 'footer_inventario',
        'impresora_compras',   'papel_tamano_compras',   'logo_compras',    'qr_compras',    'qr_url_compras',    'footer_compras',
        'print_agent_secret_key',
        'mostrar_logo',
        'ticket_footer_texto',
        // WhatsApp API
        'whatsapp_token',
        'whatsapp_phone_id',
        'whatsapp_enabled',
        // Green API (WhatsApp)
        'greenapi_notif_ventas',
        'greenapi_group_ventas',
        'greenapi_group_ventas_nombre',
        'greenapi_notif_credito',
        'greenapi_notif_pago_credito',
        'greenapi_notif_prestamo',
        'greenapi_notif_devolucion_prestamo',
        'greenapi_notif_vencimiento_prestamo',
        // Ubicación tienda
        'latitud',
        'longitud',
        // Facebook API
        'facebook_page_id',
        'facebook_access_token',
        'facebook_enabled',
        // Módulo Préstamos
        'prestamos_enabled',
        'prestamos_categoria_id',
        // Módulo Hospedajes
        'hospedajes_enabled',
        // Módulo Compras
        'compras_enabled',
        // Módulo Ventas
        'ventas_enabled',
        'ventas_solo_unidad',
        'ventas_iniciar_unidad',
        // Importación
        'ultima_importacion',
        'formato_importacion',
        // Inventario
        'inventario_items',
    ];

    protected $casts = [
        'sueldo_base' => 'decimal:2',
        'papel_copias' => 'integer',
        'corte_automatico' => 'boolean',
        'abrir_cajon' => 'boolean',
        'sonido_apertura' => 'boolean',
        'ancho_caracteres' => 'integer',
        'impresion_auto_venta' => 'boolean',
        'impresion_auto_prestamo' => 'boolean',
        'impresion_auto_inventario' => 'boolean',
        'impresion_auto_compra' => 'boolean',
        'logo_ventas' => 'boolean',
        'qr_ventas' => 'boolean',
        'footer_ventas' => 'boolean',
        'logo_compras' => 'boolean',
        'qr_compras' => 'boolean',
        'footer_compras' => 'boolean',
        'logo_prestamos' => 'boolean',
        'qr_prestamos' => 'boolean',
        'footer_prestamos' => 'boolean',
        'logo_inventario' => 'boolean',
        'qr_inventario' => 'boolean',
        'footer_inventario' => 'boolean',
        'mostrar_logo' => 'boolean',
        'whatsapp_enabled' => 'boolean',
        'greenapi_notif_ventas' => 'boolean',
        'greenapi_group_ventas' => 'string',
        'greenapi_group_ventas_nombre' => 'string',
        'greenapi_notif_credito' => 'boolean',
        'greenapi_notif_pago_credito' => 'boolean',
        'greenapi_notif_prestamo' => 'boolean',
        'greenapi_notif_devolucion_prestamo' => 'boolean',
        'greenapi_notif_vencimiento_prestamo' => 'boolean',
        'facebook_enabled' => 'boolean',
        'prestamos_enabled' => 'boolean',
        'prestamos_categoria_id' => 'integer',
        'hospedajes_enabled' => 'boolean',
        'compras_enabled' => 'boolean',
        'ventas_enabled' => 'boolean',
        'ventas_solo_unidad' => 'boolean',
        'ventas_iniciar_unidad' => 'boolean',
        'ultima_importacion' => 'datetime',
        'inventario_items' => 'integer',
    ];

    /**
     * Obtener el tenant de esta configuración.
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Obtener o crear la configuración para un tenant.
     */
    public static function getOrCreateForTenant(int $tenantId): self
    {
        return self::firstOrCreate(
            ['tenant_id' => $tenantId],
            [
                'sueldo_base' => 0,
                'impresora_tipo' => 'termica',
                'papel_tamano' => '80mm',
                'papel_copias' => 1,
                'formato_importacion' => 'excel',
            ]
        );
    }
}
