<?php

namespace Tests\Feature;

use App\Livewire\Config as ConfigComponent;
use App\Livewire\TenantSelector;
use App\Models\Compra;
use App\Models\Inventario;
use App\Models\Prestamo;
use App\Models\Tenant;
use App\Models\TenantConfig;
use App\Models\User;
use App\Models\Venta;
use App\Services\DsPrinterService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Tests\TestCase;

class DsPrinterServiceTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::where('celular', '70000000')->first() ?? User::firstOrFail();
        $this->tenant = $this->admin->tenants()->first() ?? Tenant::firstOrFail();

        Auth::login($this->admin);
        session(['current_tenant_id' => $this->tenant->id]);
    }

    public function test_encode_and_decode_section_roundtrip_uses_base64url_without_padding(): void
    {
        $plain = DsPrinterService::ESC_INIT . "Hola MiSocio 80mm\nTOTAL: Bs. 125.50\n";
        $encoded = DsPrinterService::encodeSection($plain);

        $this->assertNotEmpty($encoded);
        $this->assertStringNotContainsString('+', $encoded);
        $this->assertStringNotContainsString('/', $encoded);
        $this->assertStringNotContainsString('=', $encoded);

        $decoded = DsPrinterService::decodeSection($encoded);
        $this->assertSame($plain, $decoded);
        $this->assertSame('', DsPrinterService::encodeSection(''));
        $this->assertSame('', DsPrinterService::decodeSection(''));
    }

    public function test_clean_escpos_section_strips_cut_drawer_and_native_qr_commands(): void
    {
        $raw = DsPrinterService::ESC_INIT
            . "Producto A\n"
            . "\x1B\x70\x00\x19\xFA"              // ESC p (abrir cajón)
            . "\x1D\x28\x6B\x03\x00\x31\x43\x06"  // GS ( k (QR nativo)
            . "Total Bs. 10.00\n"
            . "\x1D\x56\x42\x03"                  // GS V 66 3 (corte parcial)
            . "\x1B\x69"                          // ESC i
            . "\x1B\x6D";                         // ESC m

        $cleaned = DsPrinterService::cleanEscposSection($raw);

        $this->assertStringContainsString('Producto A', $cleaned);
        $this->assertStringContainsString('Total Bs. 10.00', $cleaned);
        $this->assertStringNotContainsString("\x1B\x70", $cleaned);
        $this->assertStringNotContainsString("\x1D\x28\x6B", $cleaned);
        $this->assertStringNotContainsString("\x1D\x56", $cleaned);
        $this->assertStringNotContainsString("\x1B\x69", $cleaned);
        $this->assertStringNotContainsString("\x1B\x6D", $cleaned);
    }

    public function test_assemble_job_preserves_strict_universaljob_v3_key_order_and_invariants(): void
    {
        $config = TenantConfig::getOrCreateForTenant($this->tenant->id);
        $config->update([
            'impresora_nombre'    => 'PerfilGlobal',
            'impresora_ventas'    => 'POS-Caja-1',
            'papel_tamano_ventas' => '58mm',
            'logo_ventas'         => true,
            'qr_ventas'           => true,
            'footer_ventas'       => true,
            'impresion_auto_venta'=> true,
        ]);

        $svc = app(DsPrinterService::class);
        $job = $svc->assembleJob(
            'ventas',
            DsPrinterService::ESC_INIT . "CABECERA\n",
            "CUERPO\n",
            "TOTALES\n",
            "PIE\n",
            'https://misocio.test/ticket/venta/1',
            [],
            $config
        );

        $expectedKeys = [
            'version', 'printer', 'format', 'paper', 'logo', 'qr',
            'footer_enabled', 'auto_print', 'header', 'body', 'totals',
            'qr_content', 'footer',
        ];
        $this->assertSame($expectedKeys, array_keys($job));
        $this->assertSame(3, $job['version']);
        $this->assertSame('POS-Caja-1', $job['printer']);
        $this->assertSame('escpos-gzip-base64url', $job['format']);
        $this->assertSame('58mm', $job['paper']);
        $this->assertTrue($job['logo']);
        $this->assertTrue($job['qr']);
        $this->assertTrue($job['footer_enabled']);
        $this->assertTrue($job['auto_print']);
        $this->assertSame('https://misocio.test/ticket/venta/1', $job['qr_content']);

        // URI round-trip
        $uri = DsPrinterService::buildJobUri($job);
        $this->assertStringStartsWith('print://job?data=', $uri);
        $this->assertLessThanOrEqual(DsPrinterService::MAX_URI_LENGTH, strlen($uri));
        $this->assertSame($job, DsPrinterService::decodeJobUri($uri));

        // Invariante: si qr=false => qr=false y qr_content=''
        $jobNoQr = $svc->assembleJob('ventas', 'H', 'B', 'T', 'F', 'https://example.com', ['qr' => false, 'footer_enabled' => false], $config);
        $this->assertFalse($jobNoQr['qr']);
        $this->assertSame('', $jobNoQr['qr_content']);
        $this->assertFalse($jobNoQr['footer_enabled']);
        $this->assertSame('', $jobNoQr['footer']);
    }

    public function test_build_job_prueba_and_prestamo_maps_qr_fallback(): void
    {
        $config = TenantConfig::getOrCreateForTenant($this->tenant->id);
        $config->update([
            'nombre_tienda'       => 'Tienda Prueba DS',
            'propietario_nombre'  => 'Carlos Mamani',
            'propietario_celular' => '71000001',
            'impresora_nombre'    => 'Termica80',
            'latitud'             => '-17.783327',
            'longitud'            => '-63.182132',
            'qr_prestamos'        => true,
            'qr_url_prestamos'    => null,
        ]);

        $svc = app(DsPrinterService::class);
        $prueba = $svc->buildJobPrueba($config, 'ventas');

        $this->assertTrue($prueba['ok']);
        $this->assertStringStartsWith('print://job?data=', $prueba['uri']);
        $decoded = DsPrinterService::decodeJobUri($prueba['uri']);
        $footerPlain = DsPrinterService::decodeSection($decoded['footer']);
        $this->assertStringContainsString('GERENTE PROPIETARIO', $footerPlain);
        $this->assertStringContainsString('Carlos Mamani', $footerPlain);
        // No ESC a 1 command in footer (uses spaces via centerText)
        $this->assertStringNotContainsString("\x1B\x61\x01", $footerPlain);

        // QR fallback para préstamos usando lat/lng de la tienda
        $qrMaps = $svc->resolverUrlQr('prestamos', null, [], $config);
        $this->assertSame('https://www.google.com/maps?q=-17.783327,-63.182132', $qrMaps);
    }

    public function test_config_livewire_saves_ds_printer_settings_and_dispatches_print_uri(): void
    {
        Livewire::test(ConfigComponent::class)
            ->set('impresora_nombre', 'ImpresoraGlobal')
            ->set('impresora_ventas', 'Caja-POS-80')
            ->set('papel_tamano_ventas', '58mm')
            ->set('logo_ventas', false)
            ->set('qr_ventas', true)
            ->set('qr_url_ventas', 'https://misocio.test/v/{folio}')
            ->set('footer_ventas', true)
            ->set('impresion_auto_venta', true)
            ->call('guardarImpresion')
            ->assertHasNoErrors()
            ->call('impresionPrueba', 'ventas')
            ->assertDispatched('print-agent', function ($name, $params) {
                return isset($params['uri'])
                    && str_starts_with($params['uri'], 'print://job?data=')
                    && ($params['printer'] ?? '') === 'Caja-POS-80'
                    && ($params['paper'] ?? '') === '58mm';
            });

        $saved = TenantConfig::getOrCreateForTenant($this->tenant->id)->fresh();
        $this->assertSame('Caja-POS-80', $saved->impresora_ventas);
        $this->assertSame('58mm', $saved->papel_tamano_ventas);
        $this->assertFalse($saved->logo_ventas);
        $this->assertTrue($saved->qr_ventas);
        $this->assertSame('https://misocio.test/v/{folio}', $saved->qr_url_ventas);
        $this->assertTrue($saved->impresion_auto_venta);
    }

    public function test_config_page_renders_ds_printer_tab_and_mobile_header_structure(): void
    {
        $response = $this->actingAs($this->admin)
            ->withSession(['current_tenant_id' => $this->tenant->id])
            ->withCookie('config_active_tab', 'impresion')
            ->get(route('config'));

        $response->assertOk();
        $response->assertSee('ms-action-bar', false);
        $response->assertSee('ms-config-tabs', false);
        $response->assertDontSee('starter-main', false);
        $response->assertSee('DS Printer');
        $response->assertSee('UniversalJob v3');
        $response->assertSee('window.lanzarDsPrintUri', false);
        $response->assertDontSee('ms-modal-close-btn', false);
        $response->assertDontSee('/api/print/universal', false);

        // Suscripción también sin contenedor externo starter-main
        $subResp = $this->actingAs($this->admin)
            ->withSession(['current_tenant_id' => $this->tenant->id])
            ->get(route('suscripcion'));
        $subResp->assertOk();
        $subResp->assertSee('ms-action-bar', false);
        $subResp->assertDontSee('starter-main', false);
    }

    public function test_cambiar_usuario_is_completely_removed_for_admins_and_operators(): void
    {
        $this->assertFalse(class_exists('App\\Livewire\\CambiarUsuario'));

        $operador = User::factory()->create(['name' => 'Cajero Prueba']);
        $operador->tenants()->attach($this->tenant->id, [
            'role'      => 'user',
            'is_active' => true,
        ]);

        // Ni admin ni operador ven opciones, atajos ni componente de cambio de usuario
        foreach ([$this->admin, $operador] as $usuario) {
            $resp = $this->actingAs($usuario)
                ->withSession(['current_tenant_id' => $this->tenant->id])
                ->get(route('ventas'));

            $resp->assertOk();
            $resp->assertDontSee('Cambiar Usuario');
            $resp->assertDontSee('openCambiarUsuario');
            $resp->assertDontSee('msAbrirCambiarUsuario');
            $resp->assertDontSee('canSwitchUser');
            $resp->assertDontSee('Cambio rápido de usuario');
        }
    }

    public function test_landlord_cannot_enter_or_manage_tenants_that_do_not_belong_to_them(): void
    {
        $landlord = User::factory()->create([
            'name'           => 'Super Admin Landlord',
            'is_super_admin' => true,
        ]);

        $tenantAjeno = Tenant::create([
            'name'      => 'Tienda Ajena',
            'slug'      => 'tienda-ajena-' . uniqid(),
            'status'    => 1,
            'bill_date' => now()->addDays(30),
        ]);

        $tenantInactivo = Tenant::create([
            'name'      => 'Tienda Desactivada',
            'slug'      => 'tienda-desactivada-' . uniqid(),
            'status'    => 1,
            'bill_date' => now()->addDays(30),
        ]);
        $landlord->tenants()->attach($tenantInactivo->id, [
            'role'      => 'tenant',
            'is_active' => false,
        ]);

        // 1. Landlord sin tenants activos propios NO puede ingresar a un tenant ajeno ni inactivo
        $this->actingAs($landlord);
        session(['current_tenant_id' => $tenantAjeno->id]);

        $this->assertNull($landlord->currentTenant());
        $this->assertFalse($landlord->canManageCurrentTenant());
        $this->assertFalse($landlord->switchTenant($tenantAjeno->id));
        $this->assertFalse($landlord->switchTenant($tenantInactivo->id));

        $this->withSession(['current_tenant_id' => $tenantAjeno->id])
            ->get(route('dashboard'))
            ->assertRedirect(route('admin.dashboard'));

        // 2. Ahora asignamos un tenant propio al Landlord: solo puede ver e ingresar a ese tenant
        $tenantPropio = Tenant::create([
            'name'      => 'Tienda Propia Landlord',
            'slug'      => 'tienda-propia-' . uniqid(),
            'status'    => 1,
            'bill_date' => now()->addDays(30),
        ]);
        $landlord->tenants()->attach($tenantPropio->id, [
            'role'      => 'tenant',
            'is_active' => true,
        ]);

        $this->assertTrue($landlord->switchTenant($tenantPropio->id));
        $this->assertSame($tenantPropio->id, $landlord->currentTenant()?->id);
        $this->assertTrue($landlord->canManageCurrentTenant());

        // TenantSelector solo muestra el tenant propio activo y rechaza seleccionar el ajeno o inactivo
        Livewire::test(TenantSelector::class)
            ->call('open')
            ->assertSee('Tienda Propia Landlord')
            ->assertDontSee('Tienda Ajena')
            ->assertDontSee('Tienda Desactivada')
            ->call('selectTenant', $tenantAjeno->id)
            ->call('selectTenant', $tenantInactivo->id);

        $this->assertSame($tenantPropio->id, session('current_tenant_id'));
    }

    public function test_sanitize_replaces_degree_and_non_ascii_and_venta_sections_never_contain_false(): void
    {
        $svc = app(DsPrinterService::class);

        $this->assertSame(
            'Zona Villa Caluyo Av. 9 No. 206',
            $svc->sanitize('Zona Villa Caluyo Av. 9 N° 206')
        );
        $this->assertSame('10o piso - 1a puerta', $svc->sanitize('10° piso — 1ª puerta'));

        $config = TenantConfig::getOrCreateForTenant($this->tenant->id);
        $config->update([
            'nombre_tienda'       => 'LICORERIA FADI',
            'direccion'           => 'Zona Villa Caluyo Av. 9 N° 206',
            'qr_ventas'           => false,
            'footer_ventas'       => true,
            'propietario_nombre'  => 'Diego Alejandro Quinta Rios',
            'propietario_celular' => '73010688',
        ]);

        $totals = $svc->buildEscTotals(['TOTAL' => 160.0], 48);
        $footer = $svc->buildEscFooter('!Gracias por su compra!', 48, $config);

        $this->assertStringNotContainsString('false', strtolower($totals));
        $this->assertStringNotContainsString('false', strtolower($footer));

        $job = $svc->assembleJob(
            'ventas',
            $svc->buildEscHeader([
                'store'     => $config->nombre_tienda,
                'direccion' => $config->direccion,
                'title'     => 'VENTA #1199',
                'date'      => '03/12/2026 02:39',
                'user'      => 'Rodrigo Rojas',
                'client'    => 'S/N',
            ], 48),
            $svc->buildEscBody([
                ['nombre' => 'Huari Lager 440cc', 'cant' => '1p', 'precio' => 'x160.00', 'subtotal' => '160.00'],
            ], 48),
            $totals,
            $footer,
            '',
            ['qr' => false],
            $config
        );

        $this->assertFalse($job['qr']);
        $this->assertSame('', $job['qr_content']);

        foreach (['header', 'body', 'totals', 'footer'] as $sec) {
            $decoded = DsPrinterService::decodeSection($job[$sec]);
            $this->assertStringNotContainsString('false', strtolower($decoded));
            $this->assertStringNotContainsString('Â', $decoded);
        }
    }
}
