{{--
    MiSocio UI - Botón Manual "Cargar Más" para dispositivos móviles y modo retrato.
    Uso: @include('partials.mobile-load-more', ['results' => $ventas, 'label' => 'ventas'])
--}}
@if(isset($results) && method_exists($results, 'hasMorePages'))
<div class="ms-mobile-load-more-container my-3 px-2" wire:key="mobile-load-more-{{ $results->currentPage() }}-{{ $results->perPage() }}-{{ $results->total() }}">
    @if($results->hasMorePages())
        <div class="ms-load-more-card p-3 text-center">
            <div class="d-flex align-items-center justify-content-between mb-2 px-1">
                <small style="color: var(--ms-text-muted, #64748b); font-size: 0.8rem; font-weight: 600;">
                    <i class="fa-solid fa-list-check me-1 text-primary"></i>
                    Mostrando <strong>{{ $results->count() }}</strong> de <strong>{{ $results->total() }}</strong> {{ $label ?? 'registros' }}
                </small>
                <span class="badge" style="background: var(--ms-surface-hover, #f1f5f9); color: var(--ms-text-muted, #64748b); border: 1px solid var(--ms-card-border, #e2e8f0); font-size: 0.72rem; padding: 4px 8px; border-radius: 6px;">
                    Faltan {{ max(0, $results->total() - $results->count()) }}
                </span>
            </div>

            <button type="button"
                    wire:click.prevent="loadMore"
                    wire:loading.attr="disabled"
                    wire:target="loadMore"
                    class="btn ms-btn-load-more w-100 py-2 fw-bold"
                    title="Cargar más registros">
                <span wire:loading.remove wire:target="loadMore">
                    <i class="fa-solid fa-angles-down me-1"></i> Cargar más {{ $label ?? 'registros' }} (+10)
                </span>
                <span wire:loading wire:target="loadMore">
                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                    Cargando {{ $label ?? 'registros' }}...
                </span>
            </button>
        </div>
    @elseif($results->total() > 0)
        <div class="text-center py-2" style="color: var(--ms-text-muted, #64748b); font-size: 0.82rem; font-weight: 600;">
            <i class="fa-solid fa-check-double me-1 text-success"></i> Todos los registros cargados ({{ $results->total() }})
        </div>
    @endif
</div>
@endif
