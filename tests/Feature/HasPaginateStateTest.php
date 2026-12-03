<?php

namespace Tests\Feature;

use App\Livewire\Categorias;
use App\Livewire\Clientes;
use App\Livewire\Compras;
use App\Livewire\Hospedajes;
use App\Livewire\Inventarios;
use App\Livewire\Kardex;
use App\Livewire\Landlord\GaleriaManager;
use App\Livewire\Landlord\PagosManager;
use App\Livewire\Landlord\PlanesSuscripcion;
use App\Livewire\Landlord\TenantsManager;
use App\Livewire\Movimientos;
use App\Livewire\Prestamos;
use App\Livewire\Productos;
use App\Livewire\Usuarios;
use App\Livewire\Ventas;
use App\Models\Categoria;
use App\Models\Prestamo;
use App\Models\Producto;
use App\Models\Tenant;
use App\Models\TenantConfig;
use App\Models\User;
use App\Traits\HasPaginateState;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class HasPaginateStateTest extends TestCase
{
    use DatabaseTransactions;

    private function createTenantAdmin(): array
    {
        $tenant = Tenant::create([
            'name' => 'Tienda Test',
            'theme_number' => 3,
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
            'name' => 'Admin Test',
            'celular' => '70000001',
            'password' => Hash::make('1234'),
            'is_super_admin' => false,
        ]);

        $tenant->users()->attach($user->id, ['role' => 'tenant', 'is_active' => true]);

        return [$tenant, $user];
    }

    public function test_trait_loads_cookie_clamps_bounds_and_loads_more(): void
    {
        $harness = new class {
            use HasPaginateState;
            public int $perPage = 12;
            public string $search = '';
            public ?string $fecha_inicio = null;
            public ?string $fecha_fin = null;
            public int $resetCalls = 0;

            public function resetPage(): void
            {
                $this->resetCalls++;
            }
        };

        unset($_COOKIE['paginateVentas']);
        $harness->loadPaginateState('ventas', 15);
        $this->assertSame(15, $harness->perPage);

        $_COOKIE['paginateVentas'] = '45';
        $harness->loadPaginateState('ventas', 15);
        $this->assertSame(45, $harness->perPage);

        $harness->loadMore(10);
        $this->assertSame(55, $harness->perPage);
        $this->assertSame(1, $harness->resetCalls);

        $harness->updatedPerPage(999);
        $this->assertSame(200, $harness->perPage);

        $harness->updatedPerPage(-5);
        $this->assertSame(1, $harness->perPage);

        $harness->onGlobalSearch('coca');
        $this->assertSame('coca', $harness->search);

        $harness->onGlobalDateFilter('2026-01-01', '2026-01-31');
        $this->assertSame('2026-01-01', $harness->fecha_inicio);
        $this->assertSame('2026-01-31', $harness->fecha_fin);

        unset($_COOKIE['paginateVentas']);
    }

    public function test_prestamos_orders_by_priority_without_default_date_filter(): void
    {
        [$tenant, $user] = $this->createTenantAdmin();

        $devuelto = Prestamo::create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'numero_folio' => 1,
            'estado' => 'Devuelto',
            'total' => 50,
            'expired_at' => now()->subDays(10),
        ]);

        $vencido = Prestamo::create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'numero_folio' => 2,
            'estado' => 'Prestado',
            'total' => 60,
            'expired_at' => now()->subDays(2),
        ]);

        $prestado = Prestamo::create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'numero_folio' => 3,
            'estado' => 'Prestado',
            'total' => 70,
            'expired_at' => now()->addDays(5),
        ]);

        $pendiente = Prestamo::create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'numero_folio' => 4,
            'estado' => 'Pendiente',
            'total' => 80,
        ]);

        $this->actingAs($user);
        session(['current_tenant_id' => $tenant->id]);

        Livewire::test(Prestamos::class)
            ->assertSet('fecha_inicio', null)
            ->assertSet('fecha_fin', null)
            ->assertViewHas('prestamos', function ($paginator) use ($pendiente, $prestado, $vencido, $devuelto) {
                $ids = $paginator->getCollection()->pluck('id')->all();
                return $ids === [$pendiente->id, $prestado->id, $vencido->id, $devuelto->id];
            })
            ->call('loadMore', 10)
            ->assertSet('perPage', 22);
    }

    public function test_all_modernized_tenant_pages_render_with_new_shell_and_dynamic_tenant_color(): void
    {
        [$tenant, $user] = $this->createTenantAdmin();
        TenantConfig::where('tenant_id', $tenant->id)->update(['hospedajes_enabled' => true]);

        $expectedColor = getThemeColor($tenant->theme_number);
        $routes = [
            'ventas',
            'compras',
            'prestamos',
            'productos',
            'clientes',
            'categorias',
            'usuarios',
            'movimientos',
            'kardex',
            'inventarios',
            'hospedajes',
        ];

        foreach ($routes as $routeName) {
            $resp = $this->actingAs($user)
                ->withSession(['current_tenant_id' => $tenant->id])
                ->get(route($routeName));

            $resp->assertOk()
                ->assertSee('--theme-default: ' . $expectedColor, false)
                ->assertSee('ms-tenant-shell', false)
                ->assertSee('misocio-ui.css', false)
                ->assertSee('misocio-ux.js', false);
        }
    }

    public function test_all_paginated_modules_load_more_and_have_valid_single_root(): void
    {
        [$tenant, $user] = $this->createTenantAdmin();
        TenantConfig::where('tenant_id', $tenant->id)->update(['hospedajes_enabled' => true]);

        // Crear 22 productos para verificar paginación real (15 -> loadMore -> 22)
        $cat = Categoria::create([
            'tenant_id' => $tenant->id,
            'nombre'    => 'Bebidas Test',
        ]);
        for ($i = 1; $i <= 22; $i++) {
            Producto::create([
                'tenant_id'        => $tenant->id,
                'categoria_id'     => $cat->id,
                'nombre'           => sprintf('Producto PagTest %02d', $i),
                'medida'           => 'Unidad',
                'cantidad'         => 1,
                'precio_de_compra' => 5,
                'precio_por_mayor' => 8,
                'precio_por_menor' => 10,
                'stock'            => 10,
                'control'          => true,
            ]);
        }

        $this->actingAs($user);
        session(['current_tenant_id' => $tenant->id]);

        // 1. Verificar Productos end-to-end (incluye botón Cargar más y raíz única sin <script> suelto)
        $prodComp = Livewire::test(Productos::class)
            ->assertSet('perPage', 15)
            ->assertSee('Cargar más productos (+10)')
            ->assertSee('Producto PagTest 01')
            ->assertDontSee('Producto PagTest 22');

        $this->assertStringEndsWith('</div>', trim($prodComp->html()));

        $prodComp->call('loadMore')
            ->assertSet('perPage', 25)
            ->assertSee('Producto PagTest 22')
            ->assertSee('Todos los registros cargados (22)');

        // 2. Verificar loadMore en los 11 módulos paginados de tenant
        $tenantModules = [
            Ventas::class      => 12,
            Compras::class     => 12,
            Prestamos::class   => 12,
            Productos::class   => 15,
            Categorias::class  => 15,
            Clientes::class    => 21,
            Usuarios::class    => 15,
            Movimientos::class => 15,
            Kardex::class      => 7,
            Inventarios::class => 12,
            Hospedajes::class  => 15,
        ];

        foreach ($tenantModules as $componentClass => $defaultPerPage) {
            $comp = Livewire::test($componentClass)
                ->assertSet('perPage', $defaultPerPage)
                ->call('loadMore')
                ->assertSet('perPage', $defaultPerPage + 10);

            $this->assertStringEndsWith('</div>', trim($comp->html()), "{$componentClass} debe tener un único elemento raíz </div>");
        }

        // 3. Verificar loadMore en los 4 módulos paginados de landlord
        $landlord = User::create([
            'name'           => 'Landlord PagTest',
            'celular'        => '70000099',
            'password'       => Hash::make('1234'),
            'is_super_admin' => true,
        ]);
        $this->actingAs($landlord);

        $landlordModules = [
            GaleriaManager::class    => 24,
            PagosManager::class      => 15,
            PlanesSuscripcion::class => 10,
            TenantsManager::class    => 10,
        ];

        foreach ($landlordModules as $componentClass => $defaultPerPage) {
            $comp = Livewire::test($componentClass)
                ->assertSet('perPage', $defaultPerPage)
                ->call('loadMore')
                ->assertSet('perPage', $defaultPerPage + 10);

            $this->assertStringEndsWith('</div>', trim($comp->html()), "{$componentClass} debe tener un único elemento raíz </div>");
        }
    }
}
