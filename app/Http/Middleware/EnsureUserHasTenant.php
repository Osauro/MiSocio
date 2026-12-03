<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasTenant
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Verificar que el usuario esté autenticado
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        // Permitir acceso a la página de suscripción sin tenant
        if ($request->routeIs('suscripcion.create')) {
            return $next($request);
        }

        // Verificar que el usuario tenga al menos un tenant ACTIVO propio (aplica también a Landlord)
        $tieneTenantActivo = DB::table('tenant_user')
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->exists();

        if (!$tieneTenantActivo) {
            session()->forget('current_tenant_id');
            if ($user->isSuperAdmin()) {
                return redirect()->route('admin.dashboard')
                    ->with('warning', 'No tienes tiendas propias activas. Como Landlord solo puedes ingresar a tenants que te pertenecen.');
            }
            return redirect()->route('suscripcion.create')->with('info', 'Necesitas crear tu primera tienda para continuar.');
        }

        // Si la sesión apunta a un tenant que no pertenece activamente al usuario, descartarlo
        $sessionTenantId = session('current_tenant_id');
        if ($sessionTenantId && !$user->belongsToActiveTenant((int) $sessionTenantId)) {
            session()->forget('current_tenant_id');
        }

        // Asegurar que haya un tenant actual propio y activo en la sesión
        if (!$user->currentTenant()) {
            $firstTenantId = DB::table('tenant_user')
                ->where('user_id', $user->id)
                ->where('is_active', true)
                ->value('tenant_id');

            if ($firstTenantId) {
                session(['current_tenant_id' => $firstTenantId]);
            } else {
                Auth::logout();
                return redirect()->route('login')->with('error', 'No se pudo establecer una tienda activa.');
            }
        }

        // Redirigir usuarios (operadores) directamente a ventas si intentan acceder al dashboard
        if ($request->routeIs('dashboard') && isUser()) {
            return redirect()->route('ventas');
        }

        return $next($request);
    }
}
