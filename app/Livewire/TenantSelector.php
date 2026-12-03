<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\Auth;

class TenantSelector extends Component
{
    public $showOverlay = false;
    public $tenants;
    public $currentTenantId;

    protected $listeners = ['openTenantSelector' => 'open'];

    public function mount()
    {
        $this->loadTenants();
    }

    public function loadTenants()
    {
        if (Auth::check()) {
            // Cargar únicamente los tenants que pertenecen activamente al usuario (aplica también a Landlord)
            $this->tenants = Auth::user()
                ->tenants()
                ->wherePivot('is_active', true)
                ->get();

            $this->currentTenantId = currentTenantId();
        }
    }

    public function open()
    {
        $this->showOverlay = true;
        $this->loadTenants();
    }

    public function close()
    {
        $this->showOverlay = false;
    }

    public function selectTenant($tenantId)
    {
        $tenantId = (int) $tenantId;
        if (!Auth::check() || !Auth::user()->belongsToActiveTenant($tenantId)) {
            return;
        }

        if (Auth::user()->switchTenant($tenantId)) {
            session()->flash('tenant_changed', true);
            $this->showOverlay = false;
            $this->js('window.location.reload()');
        }
    }

    public function render()
    {
        return view('livewire.tenant-selector');
    }
}
