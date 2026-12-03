<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class CambiarUsuario extends Component
{
    public bool $showOverlay = false;

    /** @var array<int, array<string, mixed>> */
    public array $usuarios = [];

    protected $listeners = ['openCambiarUsuario' => 'open'];

    public function open(): void
    {
        if (!canManageTenant()) {
            $this->showOverlay = false;
            $this->usuarios = [];
            return;
        }

        if ($this->showOverlay) {
            return;
        }

        $tenantId = currentTenantId();
        if (!$tenantId) {
            return;
        }

        // Listar únicamente operadores/cajeros activos de la tienda (nunca otros admins ni Landlord)
        $this->usuarios = User::where('is_super_admin', false)
            ->whereHas('tenants', function ($q) use ($tenantId) {
                $q->where('tenants.id', $tenantId)
                    ->where('tenant_user.is_active', true)
                    ->where('tenant_user.role', 'user');
            })
            ->with(['tenants' => function ($q) use ($tenantId) {
                $q->where('tenants.id', $tenantId);
            }])
            ->where('id', '!=', Auth::id())
            ->orderBy('name')
            ->get()
            ->map(fn($u) => [
                'id'     => $u->id,
                'name'   => $u->name,
                'photo'  => $u->photo_url,
                'role'   => $u->tenants->first()?->pivot->role ?? 'user',
            ])
            ->toArray();

        $this->showOverlay = true;
    }

    public function cambiarA(int $id): void
    {
        if (!canManageTenant()) {
            $this->showOverlay = false;
            return;
        }

        $tenantId = currentTenantId();
        if (!$tenantId || $id === Auth::id()) {
            return;
        }

        // Solo permitir cambiar a operadores activos de la misma tienda (nunca a otros admins ni Landlord)
        $user = User::where('id', $id)
            ->where('is_super_admin', false)
            ->whereHas('tenants', function ($q) use ($tenantId) {
                $q->where('tenants.id', $tenantId)
                    ->where('tenant_user.is_active', true)
                    ->where('tenant_user.role', 'user');
            })
            ->first();

        if (!$user) {
            return;
        }

        Auth::login($user);
        if (request()->hasSession()) {
            request()->session()->regenerate();
        }
        session(['current_tenant_id' => $tenantId]);

        $this->showOverlay = false;
        $this->redirect(ventasHabilitados() ? route('ventas') : route('habitaciones'));
    }

    public function close(): void
    {
        $this->showOverlay = false;
    }

    public function render()
    {
        return view('livewire.cambiar-usuario');
    }
}
