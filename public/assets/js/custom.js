/* ========================================
   JAVASCRIPT PERSONALIZADO DEL PROYECTO
   ======================================== */

// Funciones para Drag & Drop de imagen
function handleDragOver(e) {
    e.preventDefault();
    e.stopPropagation();
    e.currentTarget.style.borderColor = '#007bff';
    e.currentTarget.style.backgroundColor = '#e7f3ff';
}

function handleDragLeave(e) {
    e.preventDefault();
    e.stopPropagation();
    e.currentTarget.style.borderColor = '#ccc';
    e.currentTarget.style.backgroundColor = '#f8f9fa';
}

function handleDrop(e) {
    e.preventDefault();
    e.stopPropagation();
    e.currentTarget.style.borderColor = '#ccc';
    e.currentTarget.style.backgroundColor = '#f8f9fa';

    const files = e.dataTransfer.files;
    if (files.length > 0) {
        const fileInput = document.getElementById('imagen');
        fileInput.files = files;
        fileInput.dispatchEvent(new Event('change', {
            bubbles: true
        }));
    }
}

// Inicializar SweetAlert Listeners para Livewire
function initSweetAlertListeners() {
    document.addEventListener('livewire:init', () => {

        // SweetAlert - Alertas de éxito
        Livewire.on('swal:success', ({title, text}) => {
            Swal.fire({
                icon: 'success',
                title: title,
                html: text,
                showConfirmButton: false,
                timer: 2000,
                customClass: { container: 'swal2-above-overlay' }
            })
        })

        // SweetAlert - Alertas de error
        Livewire.on('swal:error', ({title, text}) => {
            Swal.fire({
                icon: 'error',
                title: title,
                html: text,
                confirmButtonText: 'Aceptar',
                customClass: { container: 'swal2-above-overlay' }
            })
        })

        // SweetAlert - Alertas de advertencia
        Livewire.on('swal:warning', ({title, text}) => {
            Swal.fire({
                icon: 'warning',
                title: title,
                html: text,
                confirmButtonText: 'Aceptar',
                customClass: { container: 'swal2-above-overlay' }
            })
        })

        // SweetAlert - Alertas de información
        Livewire.on('swal:info', ({title, text}) => {
            Swal.fire({
                icon: 'info',
                title: title,
                html: text,
                confirmButtonText: 'Aceptar',
                customClass: { container: 'swal2-above-overlay' }
            })
        })

        // SweetAlert - Confirmación de eliminación
        Livewire.on('swal:confirm', (data) => {
            const d = data[0] || data;
            Swal.fire({
                title: d.title,
                html: d.text,
                icon: d.icon || 'warning',
                showCancelButton: true,
                confirmButtonColor: d.confirmButtonColor || '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: d.confirmButtonText || 'Sí, eliminar',
                cancelButtonText: d.cancelButtonText || 'Cancelar',
                customClass: { container: 'swal2-above-overlay' }
            }).then((result) => {
                if (result.isConfirmed) {
                    const eventName = d.event || 'delete';
                    const recordId = d.id;
                    Livewire.dispatch(eventName, { id: recordId })
                }
            })
        })

        // SweetAlert - Toast notifications
        Livewire.on('swal:toast', (data) => {
            const payload = Array.isArray(data) ? (data[0] || {}) : (data || {});
            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3200,
                timerProgressBar: true,
                customClass: { container: 'swal2-above-overlay' },
                didOpen: (toast) => {
                    toast.addEventListener('mouseenter', Swal.stopTimer)
                    toast.addEventListener('mouseleave', Swal.resumeTimer)
                }
            })

            Toast.fire({
                icon: payload.type || 'info',
                title: payload.message || ''
            })
        })
    })
}

// Auto-inicializar listeners
initSweetAlertListeners();

// ── Fallback de imágenes rotas (data-fallback) ──────────────
function applyImageFallbacks(root) {
    (root || document).querySelectorAll('img[data-fallback]').forEach(function(img) {
        img.onerror = function() {
            this.onerror = null;
            this.src = this.dataset.fallback;
        };
        if (img.complete && img.naturalHeight === 0 && img.src !== img.dataset.fallback) {
            img.src = img.dataset.fallback;
        }
    });
}

document.addEventListener('DOMContentLoaded', function() { applyImageFallbacks(); });
document.addEventListener('livewire:init', function() {
    Livewire.hook('morph.updated', function(data) { applyImageFallbacks(); });
    Livewire.hook('commit', function(data) {
        setTimeout(function() { applyImageFallbacks(); }, 100);
    });
});

// Enfoque inteligente de búsqueda delegado a misocio-ux.js (no interrumpe móvil ni modales)

// Dropdown del usuario - Click para toggle
document.addEventListener('DOMContentLoaded', function() {
    // Toggle del sidebar de perfil de usuario
    const toggleProfileBtn = document.getElementById('toggleProfileSidebar');
    if (toggleProfileBtn) {
        toggleProfileBtn.addEventListener('click', function() {
            Livewire.dispatch('togglePerfilSidebar');
        });
    }
});
