<?php

namespace App\Livewire;

use App\Models\User;
use App\Services\GreenApiService;
use App\Models\TenantConfig;
use App\Traits\HasPaginateState;
use App\Traits\RequiresTenant;
use App\Traits\SweetAlertTrait;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class Usuarios extends Component
{
    use WithPagination, HasPaginateState, WithFileUploads, SweetAlertTrait, RequiresTenant;

    public $search = '';
    public $perPage;
    public $editMode = false;
    public $mostrarModal = false;

    // Campos del usuario
    public $usuarioId;
    public $name;
    public $celular;
    public $role;
    public $imagen;
    public $usuario_actual_imagen;

    protected function rules()
    {
        return [
            'name' => 'required|string|max:255',
            'celular' => 'required|string|digits:8',
            'role' => 'required|in:tenant,user',
            'imagen' => 'nullable|image|max:2048',
        ];
    }

    protected $messages = [
        'name.required' => 'El nombre es obligatorio',
        'celular.required' => 'El celular es obligatorio',
        'celular.digits' => 'El celular debe tener 8 dígitos',
        'role.required' => 'El rol es obligatorio',
    ];

    protected $listeners = ['deleteUsuario', 'asociarUsuarioExistente', 'resetPin'];

    public function mount()
    {
        $this->loadPaginateState('usuarios', 15);
    }

    public function render()
    {
        return view('livewire.usuarios', [
            'usuarios' => $this->getUsuarios(),
        ]);
    }

    public function getUsuarios()
    {
        return User::query()
            ->whereHas('tenants', function ($query) {
                $query->where('tenants.id', currentTenantId());
            })
            ->with(['tenants' => function ($query) {
                $query->where('tenants.id', currentTenantId());
            }])
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', '%' . $this->search . '%')
                        ->orWhere('celular', 'like', '%' . $this->search . '%');
                });
            })
            ->orderBy('name')
            ->paginate($this->perPage);
    }

    public function create()
    {
        $this->resetForm();
        $this->editMode = false;
        $this->mostrarModal = true;
    }

    public function edit($id)
    {
        $this->resetForm();
        $usuario = User::with(['tenants' => function ($query) {
            $query->where('tenants.id', currentTenantId());
        }])->findOrFail($id);

        $this->usuarioId = $usuario->id;
        $this->name = $usuario->name;
        $this->celular = $usuario->celular;
        $this->role = $usuario->tenants->first()?->pivot?->role ?? 'user';
        $this->usuario_actual_imagen = $usuario->imagen;

        $this->editMode = true;
        $this->mostrarModal = true;
    }

    public function save()
    {
        $this->validate($this->rules());

        // Verificar nombre duplicado en el tenant
        $nombreDuplicado = User::whereHas('tenants', function ($q) {
                $q->where('tenants.id', currentTenantId());
            })
            ->where('name', $this->name)
            ->when($this->editMode, fn($q) => $q->where('id', '!=', $this->usuarioId))
            ->exists();

        if ($nombreDuplicado) {
            $this->addError('name', 'Ya existe un usuario con ese nombre en esta tienda.');
            return;
        }

        try {
            // Procesar imagen si se subió una nueva
            $imagenPath = null;
            if ($this->imagen) {
                $imagenPath = $this->processImage($this->imagen);
            }

            if ($this->editMode) {
                $usuario = User::findOrFail($this->usuarioId);
                $data = [
                    'name' => $this->name,
                    'celular' => $this->celular,
                ];

                // Solo actualizar imagen si se subió una nueva
                if ($imagenPath) {
                    // Eliminar imagen anterior si existe
                    if ($usuario->imagen && Storage::disk('public')->exists($usuario->imagen)) {
                        Storage::disk('public')->delete($usuario->imagen);
                    }
                    $data['imagen'] = $imagenPath;
                }

                $usuario->update($data);

                // Actualizar el rol en la tabla pivot
                $usuario->tenants()->updateExistingPivot(currentTenantId(), [
                    'role' => $this->role,
                ]);

                $this->toast('success', 'Usuario actualizado exitosamente.');
            } else {
                // Verificar si ya existe un usuario con ese celular
                $usuarioExistente = User::where('celular', $this->celular)->first();

                if ($usuarioExistente) {
                    // Verificar si ya está asociado a este tenant
                    if ($usuarioExistente->tenants()->where('tenants.id', currentTenantId())->exists()) {
                        $this->alertWarning('Atención', 'Este usuario ya está asociado a tu tienda.');
                        return;
                    }

                    // Mostrar confirmación para asociar usuario existente
                    $this->dispatch('swal:confirm', [
                        'id' => $usuarioExistente->id,
                        'title' => '¡Usuario existente!',
                        'text' => "El usuario <strong>{$usuarioExistente->name}</strong> ya tiene una contraseña asignada. ¿Deseas asociarlo a tu tienda?",
                        'event' => 'asociarUsuarioExistente',
                        'confirmButtonText' => 'Sí, asociar',
                        'confirmButtonColor' => '#198754',
                    ]);
                    return;
                }

                // Generar PIN automático de 4 dígitos si no se ingresó uno
                $pin = str_pad(random_int(0, 9999), 4, '0', STR_PAD_LEFT);

                $user = User::create([
                    'name' => $this->name,
                    'celular' => $this->celular,
                    'password' => Hash::make($pin),
                    'imagen' => $imagenPath,
                ]);

                // Asociar el usuario con el tenant actual
                $user->tenants()->attach(currentTenantId(), [
                    'role' => $this->role,
                    'is_active' => true,
                ]);

                // Enviar credenciales por WhatsApp y agregar al grupo si está configurado
                try {
                    $config = TenantConfig::getOrCreateForTenant(currentTenantId());
                    $greenApi = app(GreenApiService::class);
                    $greenApi->notifyNuevoUsuario($user, $pin, $config);

                    if (!empty($config->greenapi_group_ventas) && !empty($user->celular)) {
                        $prefijo = preg_replace('/\D/', '', $config->propietario_celular_prefijo ?? '591');
                        $greenApi->addGroupParticipant(
                            $config->greenapi_group_ventas,
                            $prefijo . preg_replace('/\D/', '', $user->celular)
                        );
                    }
                } catch (\Throwable) {}

                $this->toast('success', 'Usuario creado y credenciales enviadas por WhatsApp.');
            }

            $this->resetPage();
            $this->closeModal();
        } catch (\Exception $e) {
            $this->alertError('Error', 'Error al guardar el usuario: ' . $e->getMessage());
        }
    }

    public function asociarUsuarioExistente($id)
    {
        try {
            $usuario = User::findOrFail($id);

            $usuario->tenants()->attach(currentTenantId(), [
                'role' => $this->role ?: 'user',
                'is_active' => true,
            ]);

            // Agregar al grupo de WhatsApp si está configurado
            try {
                $config = TenantConfig::getOrCreateForTenant(currentTenantId());
                if (!empty($config->greenapi_group_ventas) && !empty($usuario->celular)) {
                    $prefijo = preg_replace('/\D/', '', $config->propietario_celular_prefijo ?? '591');
                    app(GreenApiService::class)->addGroupParticipant(
                        $config->greenapi_group_ventas,
                        $prefijo . preg_replace('/\D/', '', $usuario->celular)
                    );
                }
            } catch (\Throwable) {}

            $this->toast('success', "Usuario {$usuario->name} asociado exitosamente.");
            $this->resetPage();
            $this->closeModal();
        } catch (\Exception $e) {
            $this->alertError('Error', 'No se pudo asociar el usuario: ' . $e->getMessage());
        }
    }

    public function confirmResetPin($id)
    {
        $usuario = User::findOrFail($id);
        $this->dispatch('swal:confirm', [
            'id' => $id,
            'title' => '¿Resetear PIN?',
            'text' => "Se generará un nuevo PIN y se enviará a <strong>{$usuario->name}</strong> por WhatsApp.",
            'event' => 'resetPin',
            'confirmButtonText' => 'Sí, resetear',
            'confirmButtonColor' => '#ffc107',
        ]);
    }

    public function resetPin($id)
    {
        try {
            $usuario = User::findOrFail($id);

            $pin = str_pad(random_int(0, 9999), 4, '0', STR_PAD_LEFT);
            $usuario->update(['password' => Hash::make($pin)]);

            $config = TenantConfig::getOrCreateForTenant(currentTenantId());
            $enviado = app(GreenApiService::class)->notifyResetPin($usuario, $pin, $config);

            if ($enviado) {
                $this->toast('success', "PIN reseteado y enviado a {$usuario->name} por WhatsApp.");
            } else {
                $this->toast('warning', "PIN reseteado: {$pin} — No se pudo enviar WhatsApp (revisa el celular del usuario).");
            }
        } catch (\Exception $e) {
            $this->alertError('Error', 'No se pudo resetear el PIN: ' . $e->getMessage());
        }
    }

    public function confirmDeleteUsuario($id)
    {
        $this->confirmDelete($id, '¿Eliminar usuario?', 'Esta acción no se puede revertir', 'deleteUsuario');
    }

    public function deleteUsuario($id)
    {
        try {
            $usuario = User::findOrFail($id);

            // Quitar del grupo de WhatsApp si está configurado
            try {
                $config = TenantConfig::getOrCreateForTenant(currentTenantId());
                if (!empty($config->greenapi_group_ventas) && !empty($usuario->celular)) {
                    $prefijo = preg_replace('/\D/', '', $config->propietario_celular_prefijo ?? '591');
                    app(GreenApiService::class)->removeGroupParticipant(
                        $config->greenapi_group_ventas,
                        $prefijo . preg_replace('/\D/', '', $usuario->celular)
                    );
                }
            } catch (\Throwable) {}

            $usuario->delete();

            $this->toast('success', 'Usuario eliminado exitosamente.');
            $this->resetPage();
        } catch (\Exception $e) {
            $this->alertError('Error', 'No se pudo eliminar el usuario: ' . $e->getMessage());
        }
    }

    public function closeModal()
    {
        $this->mostrarModal = false;
        $this->resetForm();
    }

    private function resetForm()
    {
        $this->usuarioId = null;
        $this->name = '';
        $this->celular = '';
        $this->role = 'user';
        $this->imagen = null;
        $this->usuario_actual_imagen = null;
        $this->resetErrorBag();
    }

    private function processImage($imagen)
    {
        // Generar nombre único para la imagen
        $filename = time() . '_' . uniqid() . '.jpg';
        $path = 'usuarios/' . $filename;

        // Procesar imagen con Intervention Image (512x512, JPG optimizado al 90%)
        $imageProcessed = Image::read($imagen->getRealPath())
            ->cover(512, 512)
            ->toJpeg(90);

        // Guardar en storage/app/public
        Storage::disk('public')->put($path, (string) $imageProcessed);

        return $path;
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }
}
