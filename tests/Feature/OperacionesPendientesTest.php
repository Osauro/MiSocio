<?php

namespace Tests\Feature;

use App\Models\Compra;
use App\Models\Tenant;
use App\Models\TenantConfig;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OperacionesPendientesTest extends TestCase
{
    use DatabaseTransactions;

    private function createTenantAndUser(string $name = 'Tienda A'): array
    {
        $tenant = Tenant::create([
            'name' => $name,
            'theme_number' => 1,
            'subscription_type' => 'mensual',
            'amount' => 100,
            'bill_date' => now()->addMonth(),
            'status' => 1,
        ]);

        TenantConfig::create([
            'tenant_id' => $tenant->id,
            'ventas_enabled' => true,
            'compras_enabled' => true,
            'prestamos_enabled' => true,
        ]);

        $user = User::create([
            'name' => 'Cajero ' . $name,
            'celular' => '72' . random_int(100000, 999999),
            'password' => Hash::make('1234'),
            'is_super_admin' => false,
        ]);

        $tenant->users()->attach($user->id, ['role' => 'tenant', 'is_active' => true]);

        return [$tenant, $user];
    }

    public function test_endpoint_returns_only_stale_pending_operations_for_current_tenant(): void
    {
        [$tenantA, $user] = $this->createTenantAndUser('Tienda A');
        [$tenantB] = $this->createTenantAndUser('Tienda B');
        $tenantB->users()->attach($user->id, ['role' => 'tenant', 'is_active' => true]);

        // Venta pendiente vieja (> 5 min) en Tenant A -> DEBE aparecer
        $ventaVieja = Venta::withoutGlobalScopes()->create([
            'tenant_id' => $tenantA->id,
            'user_id' => $user->id,
            'estado' => 'Pendiente',
            'efectivo' => 120,
            'online' => 0,
            'credito' => 0,
            'cambio' => 0,
        ]);
        $ventaVieja->forceFill(['created_at' => now()->subMinutes(12)])->save();

        // Venta pendiente reciente (< 5 min) -> NO debe aparecer
        Venta::withoutGlobalScopes()->create([
            'tenant_id' => $tenantA->id,
            'user_id' => $user->id,
            'estado' => 'Pendiente',
            'efectivo' => 50,
            'online' => 0,
            'credito' => 0,
            'cambio' => 0,
        ]);

        // Compra pendiente vieja (> 5 min) en Tenant B -> NO debe aparecer cuando el activo es Tenant A
        $compraOtroTenant = Compra::withoutGlobalScopes()->create([
            'tenant_id' => $tenantB->id,
            'user_id' => $user->id,
            'estado' => 'Pendiente',
            'efectivo' => 200,
            'credito' => 0,
        ]);
        $compraOtroTenant->forceFill(['created_at' => now()->subMinutes(20)])->save();

        $res = $this->actingAs($user)
            ->withSession(['current_tenant_id' => $tenantA->id])
            ->getJson(route('api.operaciones-pendientes'));

        $res->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('total_pendientes', 1)
            ->assertJsonPath('operaciones.0.clave', 'venta-' . $ventaVieja->id);
    }

    public function test_push_subscription_can_be_stored_and_deleted(): void
    {
        [$tenant, $user] = $this->createTenantAndUser('Tienda Push');
        $endpoint = 'https://fcm.googleapis.com/fcm/send/example-token-123';

        $this->actingAs($user)
            ->postJson(route('api.push-subscriptions.store'), [
                'endpoint' => $endpoint,
                'keys' => [
                    'p256dh' => 'BOr1-example-p256dh-key',
                    'auth' => 'example-auth-secret',
                ],
                'contentEncoding' => 'aes128gcm',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertDatabaseHas('push_subscriptions', [
            'subscribable_id' => $user->id,
            'endpoint' => $endpoint,
        ]);

        $this->actingAs($user)
            ->deleteJson(route('api.push-subscriptions.destroy'), [
                'endpoint' => $endpoint,
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertDatabaseMissing('push_subscriptions', [
            'subscribable_id' => $user->id,
            'endpoint' => $endpoint,
        ]);
    }

    public function test_pending_operations_command_runs_cleanly(): void
    {
        $this->artisan('operaciones:notificar-pendientes')
            ->assertExitCode(0);
    }
}
