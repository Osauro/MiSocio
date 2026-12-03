<?php

namespace Tests\Feature;

use App\Models\Compra;
use App\Models\Prestamo;
use App\Models\Tenant;
use App\Models\TenantConfig;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class QuickOperationRoutesTest extends TestCase
{
    use DatabaseTransactions;

    private function createUserInTenant(string $role = 'tenant', array $configOverrides = []): array
    {
        $tenant = Tenant::create([
            'name' => 'Tienda Quick',
            'theme_number' => 2,
            'subscription_type' => 'mensual',
            'amount' => 100,
            'bill_date' => now()->addMonth(),
            'status' => 1,
        ]);

        TenantConfig::create(array_merge([
            'tenant_id' => $tenant->id,
            'ventas_enabled' => true,
            'compras_enabled' => true,
            'prestamos_enabled' => true,
        ], $configOverrides));

        $user = User::create([
            'name' => 'Usuario ' . $role,
            'celular' => '71' . random_int(100000, 999999),
            'password' => Hash::make('1234'),
            'is_super_admin' => false,
        ]);

        $tenant->users()->attach($user->id, ['role' => $role, 'is_active' => true]);

        return [$tenant, $user];
    }

    public function test_crear_venta_creates_and_reuses_pending_venta(): void
    {
        [$tenant, $user] = $this->createUserInTenant('user');

        $response1 = $this->actingAs($user)
            ->withSession(['current_tenant_id' => $tenant->id])
            ->get(route('ventas.crear'));

        $venta = Venta::withoutGlobalScopes()->where('tenant_id', $tenant->id)->first();
        $this->assertNotNull($venta);
        $this->assertSame('Pendiente', $venta->estado);
        $response1->assertRedirect(route('venta', ['ventaId' => $venta->id]));

        // Segunda llamada debe reutilizar la misma venta pendiente
        $response2 = $this->actingAs($user)
            ->withSession(['current_tenant_id' => $tenant->id])
            ->get(route('ventas.crear'));

        $this->assertSame(1, Venta::withoutGlobalScopes()->where('tenant_id', $tenant->id)->count());
        $response2->assertRedirect(route('venta', ['ventaId' => $venta->id]));
    }

    public function test_crear_compra_requires_tenant_admin_and_reuses_pending(): void
    {
        [$tenant, $operator] = $this->createUserInTenant('user');

        $respOperator = $this->actingAs($operator)
            ->withSession(['current_tenant_id' => $tenant->id])
            ->get(route('compras.crear'));

        $respOperator->assertRedirect(route('compras'));
        $this->assertSame(0, Compra::withoutGlobalScopes()->where('tenant_id', $tenant->id)->count());

        [$tenant2, $admin] = $this->createUserInTenant('tenant');
        $respAdmin = $this->actingAs($admin)
            ->withSession(['current_tenant_id' => $tenant2->id])
            ->get(route('compras.crear'));

        $compra = Compra::withoutGlobalScopes()->where('tenant_id', $tenant2->id)->first();
        $this->assertNotNull($compra);
        $respAdmin->assertRedirect(route('compra', ['compraId' => $compra->id]));
    }

    public function test_crear_prestamo_respects_enabled_flag_and_creates_pending(): void
    {
        [$tenantDisabled, $adminDisabled] = $this->createUserInTenant('tenant', ['prestamos_enabled' => false]);

        $this->actingAs($adminDisabled)
            ->withSession(['current_tenant_id' => $tenantDisabled->id])
            ->get(route('prestamos.crear'))
            ->assertRedirect(route('ventas'));

        $this->assertSame(0, Prestamo::withoutGlobalScopes()->where('tenant_id', $tenantDisabled->id)->count());

        [$tenantEnabled, $adminEnabled] = $this->createUserInTenant('tenant', ['prestamos_enabled' => true]);

        $resp = $this->actingAs($adminEnabled)
            ->withSession(['current_tenant_id' => $tenantEnabled->id])
            ->get(route('prestamos.crear'));

        $prestamo = Prestamo::withoutGlobalScopes()->where('tenant_id', $tenantEnabled->id)->first();
        $this->assertNotNull($prestamo);
        $resp->assertRedirect(route('prestamo', ['prestamoId' => $prestamo->id]));
    }

    public function test_pos_screens_render_fadi_layout_with_global_header_search_and_la_paz_timezone(): void
    {
        $this->assertSame('America/La_Paz', config('app.timezone'));
        $this->assertSame('America/La_Paz', date_default_timezone_get());
        $this->assertSame('-04:00', now()->format('P'));

        [$tenant, $admin] = $this->createUserInTenant('tenant', [
            'ventas_enabled' => true,
            'compras_enabled' => true,
            'prestamos_enabled' => true,
        ]);

        // Crear y renderizar Venta POS
        $this->actingAs($admin)->withSession(['current_tenant_id' => $tenant->id])->get(route('ventas.crear'));
        $venta = Venta::withoutGlobalScopes()->where('tenant_id', $tenant->id)->firstOrFail();

        $ventaResp = $this->actingAs($admin)
            ->withSession(['current_tenant_id' => $tenant->id])
            ->get(route('venta', ['ventaId' => $venta->id]));
        $ventaResp->assertOk()
            ->assertSee('id="buscar"', false)
            ->assertSee('ms-pos-screen', false)
            ->assertSee('pos-checkout-bar', false)
            ->assertSee('pos-mobile-action-bar', false)
            ->assertDontSee('buscadorVenta', false);

        // Crear y renderizar Compra POS
        $this->actingAs($admin)->withSession(['current_tenant_id' => $tenant->id])->get(route('compras.crear'));
        $compra = Compra::withoutGlobalScopes()->where('tenant_id', $tenant->id)->firstOrFail();

        $compraResp = $this->actingAs($admin)
            ->withSession(['current_tenant_id' => $tenant->id])
            ->get(route('compra', ['compraId' => $compra->id]));
        $compraResp->assertOk()
            ->assertSee('id="buscar"', false)
            ->assertSee('ms-pos-screen', false)
            ->assertSee('pos-checkout-bar', false)
            ->assertSee('pos-mobile-action-bar', false)
            ->assertDontSee('buscadorCompra', false);

        // Crear y renderizar Préstamo POS
        $this->actingAs($admin)->withSession(['current_tenant_id' => $tenant->id])->get(route('prestamos.crear'));
        $prestamo = Prestamo::withoutGlobalScopes()->where('tenant_id', $tenant->id)->firstOrFail();

        $prestamoResp = $this->actingAs($admin)
            ->withSession(['current_tenant_id' => $tenant->id])
            ->get(route('prestamo', ['prestamoId' => $prestamo->id]));
        $prestamoResp->assertOk()
            ->assertSee('id="buscar"', false)
            ->assertSee('ms-pos-screen', false)
            ->assertSee('pos-checkout-bar', false)
            ->assertSee('pos-mobile-action-bar', false)
            ->assertSee('Pon el precio en 0 para préstamos sin garantía', false)
            ->assertDontSee('buscadorPrestamo', false);
    }
}
