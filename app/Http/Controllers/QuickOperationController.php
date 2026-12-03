<?php

namespace App\Http\Controllers;

use App\Models\Compra;
use App\Models\Prestamo;
use App\Models\Venta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class QuickOperationController extends Controller
{
    /**
     * Reutiliza una venta pendiente del usuario en el tenant actual o crea una nueva.
     */
    public function crearVenta(): RedirectResponse
    {
        if (!ventasHabilitados()) {
            return redirect()->route('ventas')
                ->with('warning', 'El módulo de ventas no está habilitado.');
        }

        $tenantId = currentTenantId();
        $userId = Auth::id();

        $venta = Venta::where('user_id', $userId)
            ->where('tenant_id', $tenantId)
            ->where('estado', 'Pendiente')
            ->first();

        if (!$venta) {
            $venta = Venta::create([
                'tenant_id' => $tenantId,
                'user_id' => $userId,
                'estado' => 'Pendiente',
                'efectivo' => 0,
                'online' => 0,
                'credito' => 0,
                'cambio' => 0,
            ]);
        }

        return redirect()->route('venta', ['ventaId' => $venta->id]);
    }

    /**
     * Reutiliza una compra pendiente del usuario en el tenant actual o crea una nueva.
     */
    public function crearCompra(): RedirectResponse
    {
        if (!comprasHabilitados()) {
            return redirect()->route('ventas')
                ->with('warning', 'El módulo de compras no está habilitado.');
        }

        if (!canManageTenant()) {
            return redirect()->route('compras')
                ->with('warning', 'No tienes permisos para crear compras manuales.');
        }

        $tenantId = currentTenantId();
        $userId = Auth::id();

        $compra = Compra::where('user_id', $userId)
            ->where('tenant_id', $tenantId)
            ->where('estado', 'Pendiente')
            ->first();

        if (!$compra) {
            $compra = Compra::create([
                'tenant_id' => $tenantId,
                'user_id' => $userId,
                'estado' => 'Pendiente',
                'efectivo' => 0,
                'credito' => 0,
            ]);
        }

        return redirect()->route('compra', ['compraId' => $compra->id]);
    }

    /**
     * Reutiliza un préstamo pendiente del usuario en el tenant actual o crea uno nuevo.
     */
    public function crearPrestamo(): RedirectResponse
    {
        if (!prestamosHabilitados()) {
            return redirect()->route('ventas')
                ->with('warning', 'El módulo de préstamos no está habilitado.');
        }

        if (!canManageTenant()) {
            return redirect()->route('ventas')
                ->with('warning', 'No tienes permisos para crear préstamos.');
        }

        $tenantId = currentTenantId();
        $userId = Auth::id();

        $prestamo = Prestamo::where('user_id', $userId)
            ->where('tenant_id', $tenantId)
            ->where('estado', 'Pendiente')
            ->first();

        if (!$prestamo) {
            $ultimoFolio = Prestamo::where('tenant_id', $tenantId)->max('numero_folio') ?? 0;

            $prestamo = Prestamo::create([
                'tenant_id' => $tenantId,
                'user_id' => $userId,
                'numero_folio' => $ultimoFolio + 1,
                'estado' => 'Pendiente',
                'total' => 0,
            ]);
        }

        return redirect()->route('prestamo', ['prestamoId' => $prestamo->id]);
    }
}
