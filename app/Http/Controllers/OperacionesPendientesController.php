<?php

namespace App\Http\Controllers;

use App\Models\Compra;
use App\Models\Prestamo;
use App\Models\TenantConfig;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class OperacionesPendientesController extends Controller
{
    /**
     * Minutos mínimos de antigüedad para alertar sobre operaciones pendientes.
     */
    public const UMBRAL_MINUTOS = 5;

    /**
     * Ventana máxima (en horas) para evitar alertas por borradores abandonados de días anteriores.
     */
    public const VENTANA_MAX_HORAS = 24;

    /**
     * Retorna las ventas, compras y préstamos en estado 'Pendiente' del usuario autenticado
     * en el tenant activo que lleven más de 5 minutos sin finalizarse.
     */
    public function index(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json([
                'ok'               => false,
                'umbral_minutos'   => self::UMBRAL_MINUTOS,
                'total_pendientes' => 0,
                'operaciones'      => [],
            ], 401);
        }

        $tenantId      = currentTenantId();
        $umbralMinutos = max(1, (int) $request->query('minutos', self::UMBRAL_MINUTOS));
        $operaciones   = self::obtenerOperacionesParaUsuario($user, $tenantId, $umbralMinutos);

        return response()
            ->json([
                'ok'               => true,
                'umbral_minutos'   => $umbralMinutos,
                'total_pendientes' => count($operaciones),
                'operaciones'      => $operaciones,
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    /**
     * Consulta multi-tenant compartida por el endpoint HTTP y el Scheduler Web Push en segundo plano.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function obtenerOperacionesParaUsuario(
        User $user,
        ?int $tenantId = null,
        int $umbralMinutos = self::UMBRAL_MINUTOS
    ): array {
        $ahora         = now();
        $limiteAntiguo = $ahora->copy()->subMinutes($umbralMinutos);
        $ventanaMin    = $ahora->copy()->subHours(self::VENTANA_MAX_HORAS);

        // En contexto HTTP pasamos el tenant activo; en CLI (scheduler) consultamos los tenants activos del usuario.
        if ($tenantId) {
            $tenantIds = [$tenantId];
        } else {
            $tenantIds = $user->tenants()
                ->where('tenants.status', 1)
                ->wherePivot('is_active', true)
                ->pluck('tenants.id')
                ->all();
        }

        if (empty($tenantIds)) {
            return [];
        }

        $configs = TenantConfig::whereIn('tenant_id', $tenantIds)->get()->keyBy('tenant_id');
        $operaciones = [];

        // 1. Ventas pendientes
        try {
            $tenantsVentas = array_values(array_filter($tenantIds, function ($tid) use ($configs) {
                $cfg = $configs->get($tid);
                return $cfg ? (bool) ($cfg->ventas_enabled ?? true) : true;
            }));

            if (!empty($tenantsVentas)) {
                $ventas = Venta::withoutGlobalScopes()
                    ->whereIn('tenant_id', $tenantsVentas)
                    ->where('estado', 'Pendiente')
                    ->where('user_id', $user->id)
                    ->where('created_at', '<=', $limiteAntiguo)
                    ->where('created_at', '>=', $ventanaMin)
                    ->withCount('ventaItems')
                    ->withSum('ventaItems', 'subtotal')
                    ->orderBy('created_at', 'ASC')
                    ->get(['id', 'tenant_id', 'numero_folio', 'efectivo', 'online', 'credito', 'created_at']);

                foreach ($ventas as $venta) {
                    $minutos    = max($umbralMinutos, (int) $venta->created_at->diffInMinutes($ahora));
                    $totalPagos = (float) ($venta->efectivo ?? 0) + (float) ($venta->online ?? 0) + (float) ($venta->credito ?? 0);
                    $total      = round(max($totalPagos, (float) ($venta->venta_items_sum_subtotal ?? 0)), 2);
                    $folio      = $venta->numero_folio ?: $venta->id;

                    $operaciones[] = [
                        'clave'        => 'venta-' . $venta->id,
                        'tipo'         => 'venta',
                        'tipo_label'   => 'Venta',
                        'id'           => (int) $venta->id,
                        'tenant_id'    => (int) $venta->tenant_id,
                        'numero_folio' => $folio,
                        'label'        => 'Venta #' . $folio,
                        'items_count'  => (int) ($venta->venta_items_count ?? 0),
                        'total'        => $total,
                        'minutos'      => $minutos,
                        'url'          => route('venta', ['ventaId' => $venta->id]),
                        'created_at'   => $venta->created_at->toIso8601String(),
                    ];
                }
            }
        } catch (\Throwable $e) {
            Log::warning('OperacionesPendientesController (ventas): ' . $e->getMessage());
        }

        // 2. Compras pendientes
        try {
            $tenantsCompras = array_values(array_filter($tenantIds, function ($tid) use ($configs) {
                $cfg = $configs->get($tid);
                return $cfg ? (bool) ($cfg->compras_enabled ?? true) : true;
            }));

            if (!empty($tenantsCompras)) {
                $compras = Compra::withoutGlobalScopes()
                    ->whereIn('tenant_id', $tenantsCompras)
                    ->where('estado', 'Pendiente')
                    ->where('user_id', $user->id)
                    ->where('created_at', '<=', $limiteAntiguo)
                    ->where('created_at', '>=', $ventanaMin)
                    ->withCount('compraItems')
                    ->withSum('compraItems', 'subtotal')
                    ->orderBy('created_at', 'ASC')
                    ->get(['id', 'tenant_id', 'numero_folio', 'efectivo', 'credito', 'created_at']);

                foreach ($compras as $compra) {
                    $minutos    = max($umbralMinutos, (int) $compra->created_at->diffInMinutes($ahora));
                    $totalPagos = (float) ($compra->efectivo ?? 0) + (float) ($compra->credito ?? 0);
                    $total      = round(max($totalPagos, (float) ($compra->compra_items_sum_subtotal ?? 0)), 2);
                    $folio      = $compra->numero_folio ?: $compra->id;

                    $operaciones[] = [
                        'clave'        => 'compra-' . $compra->id,
                        'tipo'         => 'compra',
                        'tipo_label'   => 'Compra',
                        'id'           => (int) $compra->id,
                        'tenant_id'    => (int) $compra->tenant_id,
                        'numero_folio' => $folio,
                        'label'        => 'Compra #' . $folio,
                        'items_count'  => (int) ($compra->compra_items_count ?? 0),
                        'total'        => $total,
                        'minutos'      => $minutos,
                        'url'          => route('compra', ['compraId' => $compra->id]),
                        'created_at'   => $compra->created_at->toIso8601String(),
                    ];
                }
            }
        } catch (\Throwable $e) {
            Log::warning('OperacionesPendientesController (compras): ' . $e->getMessage());
        }

        // 3. Préstamos pendientes
        try {
            $tenantsPrestamos = array_values(array_filter($tenantIds, function ($tid) use ($configs) {
                $cfg = $configs->get($tid);
                return $cfg ? (bool) ($cfg->prestamos_enabled ?? true) : true;
            }));

            if (!empty($tenantsPrestamos)) {
                $prestamos = Prestamo::withoutGlobalScopes()
                    ->whereIn('tenant_id', $tenantsPrestamos)
                    ->where('estado', 'Pendiente')
                    ->where('user_id', $user->id)
                    ->where('created_at', '<=', $limiteAntiguo)
                    ->where('created_at', '>=', $ventanaMin)
                    ->withCount('prestamoItems')
                    ->withSum('prestamoItems', 'subtotal')
                    ->orderBy('created_at', 'ASC')
                    ->get(['id', 'tenant_id', 'numero_folio', 'total', 'created_at']);

                foreach ($prestamos as $prestamo) {
                    $minutos = max($umbralMinutos, (int) $prestamo->created_at->diffInMinutes($ahora));
                    $total   = round(max((float) ($prestamo->total ?? 0), (float) ($prestamo->prestamo_items_sum_subtotal ?? 0)), 2);
                    $folio   = $prestamo->numero_folio ?: $prestamo->id;

                    $operaciones[] = [
                        'clave'        => 'prestamo-' . $prestamo->id,
                        'tipo'         => 'prestamo',
                        'tipo_label'   => 'Préstamo',
                        'id'           => (int) $prestamo->id,
                        'tenant_id'    => (int) $prestamo->tenant_id,
                        'numero_folio' => $folio,
                        'label'        => 'Préstamo #' . $folio,
                        'items_count'  => (int) ($prestamo->prestamo_items_count ?? 0),
                        'total'        => $total,
                        'minutos'      => $minutos,
                        'url'          => route('prestamo', ['prestamoId' => $prestamo->id]),
                        'created_at'   => $prestamo->created_at->toIso8601String(),
                    ];
                }
            }
        } catch (\Throwable $e) {
            Log::warning('OperacionesPendientesController (prestamos): ' . $e->getMessage());
        }

        // Ordenar de la más antigua a la más reciente
        usort($operaciones, fn ($a, $b) => $b['minutos'] <=> $a['minutos']);

        return $operaciones;
    }
}
