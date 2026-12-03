<?php

namespace Tests\Feature;

use App\Livewire\CambiarUsuario;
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

    public function test_cambiar_usuario_stays_closed_and_has_no_inline_script_inside_root(): void
    {
        $component = Livewire::test(CambiarUsuario::class)
            ->assertSet('showOverlay', false)
            ->assertDontSee('class="cu-overlay"', false)
            ->assertDontSee("addEventListener('keydown'", false);

        $component->dispatch('openCambiarUsuario')
            ->assertSet('showOverlay', true)
            ->assertSee('Cambiar de Usuario')
            ->call('close')
            ->assertSet('showOverlay', false)
            ->assertDontSee('Cambiar de Usuario');
    }

    public function test_config_page_renders_ds_printer_tab_and_mobile_header_structure(): void
    {
        $response = $this->actingAs($this->admin)
            ->withSession(['current_tenant_id' => $this->tenant->id])
            ->withCookie('config_active_tab', 'impresion')
            ->get(route('config'));

        $response->assertOk();
        $response->assertSee('DS Printer');
        $response->assertSee('UniversalJob v3');
        $response->assertSee('window.lanzarDsPrintUri', false);
        $response->assertSee('ms-modal-close-btn', false);
        $response->assertDontSee('/api/print/universal', false);
    }

    public function test_cambiar_usuario_is_restricted_to_admins_and_one_way_into_operator(): void
    {
        $operador = User::factory()->create(['name' => 'Cajero Prueba']);
        $operador->tenants()->attach($this->tenant->id, [
            'role'      => 'user',
            'is_active' => true,
        ]);

        // Usuario de otro tenant (no debe poder ser alcanzado por el admin de este tenant)
        $otroTenant = Tenant::create([
            'name'      => 'Otra Tienda',
            'slug'      => 'otra-tienda-' . uniqid(),
            'is_active' => true,
        ]);
        $usuarioAjeno = User::factory()->create(['name' => 'Externo']);
        $usuarioAjeno->tenants()->attach($otroTenant->id, [
            'role'      => 'user',
            'is_active' => true,
        ]);

        // 1. Como operador/cajero: NO puede ver el UI ni abrir ni ejecutar cambiarA()
        $this->actingAs($operador);
        session(['current_tenant_id' => $this->tenant->id]);

        $ventasResp = $this->withSession(['current_tenant_id' => $this->tenant->id])
            ->get(route('ventas'));
        $ventasResp->assertOk();
        $ventasResp->assertDontSee('Cambiar Usuario');
        $ventasResp->assertDontSee('openCambiarUsuario');
        $ventasResp->assertSee('"canSwitchUser":false', false);

        Livewire::test(CambiarUsuario::class)
            ->dispatch('openCambiarUsuario')
            ->assertSet('showOverlay', false)
            ->call('cambiarA', $this->admin->id)
            ->assertSet('showOverlay', false);

        $this->assertSame($operador->id, auth()->id());

        // 2. Como admin: SÍ puede abrir, NO puede cambiar a usuario de otro tenant, SÍ puede cambiar a su operador
        $this->actingAs($this->admin);
        session(['current_tenant_id' => $this->tenant->id]);

        Livewire::test(CambiarUsuario::class)
            ->dispatch('openCambiarUsuario')
            ->assertSet('showOverlay', true)
            ->assertSee('Cajero Prueba')
            ->assertDontSee('Externo')
            ->call('cambiarA', $usuarioAjeno->id);

        $this->assertSame($this->admin->id, auth()->id());

        Livewire::test(CambiarUsuario::class)
            ->call('cambiarA', $operador->id)
            ->assertRedirect(route('ventas'));

        // 3. Una vez cambiado al operador, ya no puede volver a modo admin sin iniciar sesión nuevamente
        $this->assertSame($operador->id, auth()->id());
        $this->assertFalse(canManageTenant());

        Livewire::test(CambiarUsuario::class)
            ->dispatch('openCambiarUsuario')
            ->assertSet('showOverlay', false)
            ->call('cambiarA', $this->admin->id);

        $this->assertSame($operador->id, auth()->id());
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

        // 3. Un admin normal NO puede escalar a Landlord ni a otro admin vía CambiarUsuario
        $otroAdmin = User::factory()->create(['name' => 'Otro Admin']);
        $otroAdmin->tenants()->attach($this->tenant->id, ['role' => 'tenant', 'is_active' => true]);
        $landlord->tenants()->attach($this->tenant->id, ['role' => 'tenant', 'is_active' => true]);

        $this->actingAs($this->admin);
        session(['current_tenant_id' => $this->tenant->id]);

        Livewire::test(CambiarUsuario::class)
            ->dispatch('openCambiarUsuario')
            ->assertDontSee('Super Admin Landlord')
            ->assertDontSee('Otro Admin')
            ->call('cambiarA', $landlord->id)
            ->call('cambiarA', $otroAdmin->id);

        $this->assertSame($this->admin->id, auth()->id());
    }
}
