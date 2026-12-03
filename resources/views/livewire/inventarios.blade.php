<div x-data="{ viewMode: localStorage.getItem('ms_view_inventarios') || 'table', setView(m) { this.viewMode = m; localStorage.setItem('ms_view_inventarios', m); } }">
    <div class="ms-action-bar">
        <h1 class="ms-action-title">
            <i class="fa-solid fa-boxes-stacked"></i>
            <span>Inventarios</span>
        </h1>
        <div class="ms-action-buttons">
            <div class="ms-view-switch" title="Cambiar vista">
                <button type="button" :class="{ 'active': viewMode === 'cards' }" @click="setView('cards')" title="Tarjetas">
                    <i class="fa-solid fa-grip"></i>
                </button>
                <button type="button" :class="{ 'active': viewMode === 'table' }" @click="setView('table')" title="Tabla">
                    <i class="fa-solid fa-table-list"></i>
                </button>
            </div>
            <button type="button" class="ms-icon-btn btn-primary-ms" wire:click="crearInventario" title="Nuevo inventario">
                <i class="fa-solid fa-plus"></i>
                <span class="d-none d-sm-inline">Nuevo Inventario</span>
            </button>
        </div>
    </div>

    <div class="ms-results-scrollable">
        @if($inventarios->count() > 0)
            {{-- Vista Tarjetas --}}
            <div class="ms-card-grid" x-show="viewMode === 'cards'" x-cloak>
                @foreach($inventarios as $inv)
                    @php
                        $sobra = 0; $sobrante = 0.0;
                        $falta = 0; $faltante = 0.0;
                        foreach ($inv->items as $item) {
                            $prod = $item->producto;
                            if (!$prod) continue;
                            $cantidad = $prod->cantidad ?? 1;
                            $abs      = abs($item->diferencia);
                            $unidades = $cantidad > 1 ? ($abs / $cantidad) : $abs;
                            if ($item->diferencia > 0) {
                                $sobra    += $item->diferencia;
                                $sobrante += $unidades * (float)($prod->precio_de_compra ?? 0);
                            } elseif ($item->diferencia < 0) {
                                $falta    += $abs;
                                $faltante += $unidades * (float)($prod->precio_por_mayor ?? 0);
                            }
                        }
                        $total = $sobrante - $faltante;
                    @endphp
                    <div class="ms-result-card {{ $inv->estado === 'Eliminado' ? 'opacity-75' : '' }}" wire:key="inv-card-{{ $inv->id }}">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold">#{{ str_pad($inv->numero_folio, 6, '0', STR_PAD_LEFT) }}</span>
                            @if($inv->estado === 'Pendiente')
                                <span class="badge bg-warning text-dark">Pendiente</span>
                            @elseif($inv->estado === 'Eliminado')
                                <span class="badge bg-danger">Eliminado</span>
                            @else
                                <span class="badge bg-success">Completo</span>
                            @endif
                        </div>

                        <div class="d-flex justify-content-between small text-muted">
                            <span><i class="fa-regular fa-clock me-1"></i>{{ $inv->created_at->format('d/m/Y H:i') }}</span>
                            <span><i class="fa-solid fa-user me-1"></i>{{ $inv->user->name ?? 'N/A' }}</span>
                        </div>

                        <div class="d-flex justify-content-between small">
                            <span class="text-success">Sobra: <strong>{{ $sobra }}</strong> ({{ number_format($sobrante, 2) }})</span>
                            <span class="text-danger">Falta: <strong>{{ $falta }}</strong> ({{ number_format($faltante, 2) }})</span>
                        </div>

                        <div class="d-flex justify-content-between align-items-center pt-2 border-top" style="border-color: var(--ms-divider) !important;">
                            <strong class="{{ $total > 0 ? 'text-success' : ($total < 0 ? 'text-danger' : 'text-muted') }}">
                                Dif: Bs. {{ number_format($total, 2) }}
                            </strong>
                            <div class="d-flex gap-1">
                                @if($inv->estado === 'Pendiente')
                                    <button type="button" class="ms-micro-btn success" wire:click="imprimirTicket({{ $inv->id }})" title="Imprimir hoja de conteo (DS Printer)">
                                        <i class="fa-solid fa-print"></i>
                                    </button>
                                    <a href="{{ route('inventario', ['inventarioId' => $inv->id]) }}" class="ms-micro-btn" title="Continuar">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </a>
                                    <button type="button" class="ms-micro-btn danger"
                                        @click="window.misocioConfirm({ title: '¿Eliminar inventario?', text: 'Se eliminará este inventario pendiente.', confirmButtonText: 'Sí, eliminar' }, () => $wire.eliminar({{ $inv->id }}))"
                                        title="Eliminar">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                @else
                                    <button type="button" class="ms-micro-btn" wire:click="verDetalles({{ $inv->id }})" title="Ver detalles">
                                        <i class="fa-solid fa-eye"></i>
                                    </button>
                                    <button type="button" class="ms-micro-btn success" wire:click="imprimirTicket({{ $inv->id }})" title="Imprimir ticket (DS Printer)">
                                        <i class="fa-solid fa-print"></i>
                                    </button>
                                    <a href="{{ route('inventario.pdf', $inv->id) }}" target="_blank" class="ms-micro-btn danger" title="PDF">
                                        <i class="fa-solid fa-file-pdf"></i>
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Vista Tabla --}}
            <div class="card" x-show="viewMode === 'table'">
                <div class="table-responsive">
                    <table class="table table-hover table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width:1%; white-space:nowrap;">ID</th>
                                <th style="width:1%; white-space:nowrap;">Fecha</th>
                                <th style="width:1%; white-space:nowrap;">Hora</th>
                                <th class="d-none d-md-table-cell">Usuario</th>
                                <th class="text-end" style="width:1%; white-space:nowrap;">Sobra</th>
                                <th class="text-end d-none d-md-table-cell" style="width:1%; white-space:nowrap;">Sobrante</th>
                                <th class="text-end" style="width:1%; white-space:nowrap;">Falta</th>
                                <th class="text-end d-none d-md-table-cell" style="width:1%; white-space:nowrap;">Faltante</th>
                                <th class="text-end" style="width:1%; white-space:nowrap;">Total</th>
                                <th style="width:10px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($inventarios as $inv)
                                @php
                                    $sobra = 0; $sobrante = 0.0;
                                    $falta = 0; $faltante = 0.0;
                                    foreach ($inv->items as $item) {
                                        $prod = $item->producto;
                                        if (!$prod) continue;
                                        $cantidad = $prod->cantidad ?? 1;
                                        $abs      = abs($item->diferencia);
                                        $unidades = $cantidad > 1 ? ($abs / $cantidad) : $abs;
                                        if ($item->diferencia > 0) {
                                            $sobra    += $item->diferencia;
                                            $sobrante += $unidades * (float)($prod->precio_de_compra ?? 0);
                                        } elseif ($item->diferencia < 0) {
                                            $falta    += $abs;
                                            $faltante += $unidades * (float)($prod->precio_por_mayor ?? 0);
                                        }
                                    }
                                    $total = $sobrante - $faltante;
                                @endphp
                                <tr class="{{ $inv->estado === 'Eliminado' ? 'opacity-50' : '' }}" wire:key="inv-row-{{ $inv->id }}">
                                    <td style="white-space:nowrap;">
                                        <span class="fw-bold">{{ str_pad($inv->numero_folio, 6, '0', STR_PAD_LEFT) }}</span>
                                        @if($inv->estado === 'Pendiente')
                                            <span class="badge bg-warning text-dark ms-1">Pendiente</span>
                                        @elseif($inv->estado === 'Eliminado')
                                            <span class="badge bg-danger ms-1">Eliminado</span>
                                        @endif
                                    </td>
                                    <td style="white-space:nowrap;">{{ $inv->created_at->format('d/m/Y') }}</td>
                                    <td style="white-space:nowrap;">{{ $inv->created_at->format('H:i') }}</td>
                                    <td class="d-none d-md-table-cell">{{ $inv->user->name ?? 'N/A' }}</td>
                                    <td class="text-end text-success fw-bold" style="white-space:nowrap;">{{ $sobra > 0 ? $sobra : '-' }}</td>
                                    <td class="text-end text-success d-none d-md-table-cell" style="white-space:nowrap;">{{ $sobrante > 0 ? number_format($sobrante, 2) : '-' }}</td>
                                    <td class="text-end text-danger fw-bold" style="white-space:nowrap;">{{ $falta > 0 ? $falta : '-' }}</td>
                                    <td class="text-end text-danger d-none d-md-table-cell" style="white-space:nowrap;">{{ $faltante > 0 ? number_format($faltante, 2) : '-' }}</td>
                                    <td class="text-end fw-bold {{ $total > 0 ? 'text-success' : ($total < 0 ? 'text-danger' : 'text-muted') }}" style="white-space:nowrap;">
                                        {{ ($sobra > 0 || $falta > 0) ? number_format($total, 2) : '-' }}
                                    </td>
                                    <td style="width:10px; white-space:nowrap;">
                                        @if($inv->estado === 'Pendiente')
                                            <div class="d-flex gap-1">
                                                <button type="button" class="ms-micro-btn success" wire:click="imprimirTicket({{ $inv->id }})" title="Imprimir hoja de conteo (DS Printer)">
                                                    <i class="fa-solid fa-print"></i>
                                                </button>
                                                <a href="{{ route('inventario', ['inventarioId' => $inv->id]) }}" class="ms-micro-btn" title="Continuar inventario">
                                                    <i class="fa-solid fa-pen-to-square"></i>
                                                </a>
                                                <button type="button" class="ms-micro-btn danger"
                                                    @click="window.misocioConfirm({ title: '¿Eliminar inventario?', text: 'Se eliminará este inventario pendiente.', confirmButtonText: 'Sí, eliminar' }, () => $wire.eliminar({{ $inv->id }}))"
                                                    title="Eliminar">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </div>
                                        @else
                                            <div class="d-flex gap-1">
                                                <button type="button" class="ms-micro-btn" wire:click="verDetalles({{ $inv->id }})" title="Ver detalles">
                                                    <i class="fa-solid fa-eye"></i>
                                                </button>
                                                <button type="button" class="ms-micro-btn success" wire:click="imprimirTicket({{ $inv->id }})" title="Imprimir ticket (DS Printer)">
                                                    <i class="fa-solid fa-print"></i>
                                                </button>
                                                <a href="{{ route('inventario.pdf', $inv->id) }}" target="_blank" class="ms-micro-btn danger" title="Descargar PDF">
                                                    <i class="fa-solid fa-file-pdf"></i>
                                                </a>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <div class="card text-center py-5">
                <div class="card-body">
                    <i class="fa-solid fa-boxes-stacked fa-3x text-muted opacity-50 mb-2"></i>
                    <p class="text-muted mb-2">No hay inventarios registrados</p>
                    <button type="button" class="btn btn-sm btn-primary" wire:click="crearInventario">
                        <i class="fa-solid fa-plus me-1"></i>Nuevo Inventario
                    </button>
                </div>
            </div>
        @endif

        @include('partials.mobile-load-more', ['results' => $inventarios, 'label' => 'inventarios'])
    </div>

    @include('partials.paginate-bar', ['results' => $inventarios, 'storageKey' => 'inventarios'])

    <!-- Modal de detalles -->
    @if($mostrarModal && !empty($modalData))
        @php
            $totalItems   = count($modalAllItems);
            $totalPages   = $modalPerPage > 0 ? (int)ceil($totalItems / $modalPerPage) : 1;
            $offset       = ($modalPage - 1) * $modalPerPage;
            $itemsPagina  = array_slice($modalAllItems, $offset, $modalPerPage);
            $totalGeneral = array_sum(array_column($modalAllItems, 'total'));
        @endphp

        <!-- Backdrop -->
        <div class="modal-backdrop fade show" style="z-index: 1065;"></div>

        <!-- Modal -->
        <div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true"
            style="z-index: 1070; overflow-y: auto;" wire:click.self="cerrarModal">
            <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                <div class="modal-content shadow-lg border-0">

                    <div class="modal-header text-white" style="background-color: var(--theme-default, #7366ff);">
                        <h5 class="modal-title mb-0">
                            <i class="fa-solid fa-boxes-stacked me-2"></i>Inventario #{{ $modalData['folio'] }}
                            @if($modalData['estado'] === 'Completo')
                                <span class="badge bg-success ms-2">Completo</span>
                            @else
                                <span class="badge bg-danger ms-2">Eliminado</span>
                            @endif
                        </h5>
                        <button type="button" class="btn-close btn-close-white" wire:click="cerrarModal" aria-label="Cerrar"></button>
                    </div>

                    <div class="modal-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="align-middle">Producto</th>
                                        <th class="text-end align-middle">Anterior</th>
                                        <th class="text-end align-middle">Diferencia</th>
                                        <th class="text-end align-middle">Actual</th>
                                        <th class="text-end align-middle">Precio</th>
                                        <th class="text-end align-middle">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($itemsPagina as $item)
                                        <tr>
                                            <td class="align-middle" style="max-width:220px;">
                                                <strong class="d-block text-truncate">{{ $item['nombre'] }}</strong>
                                            </td>
                                            <td class="text-end align-middle">{{ $item['sys_display'] }}</td>
                                            <td class="text-end align-middle">
                                                @if($item['diferencia'] > 0)
                                                    <span class="badge bg-success">{{ $item['dif_display'] }}</span>
                                                @elseif($item['diferencia'] < 0)
                                                    <span class="badge bg-danger">{{ $item['dif_display'] }}</span>
                                                @else
                                                    <span class="badge bg-secondary">{{ $item['dif_display'] }}</span>
                                                @endif
                                            </td>
                                            <td class="text-end align-middle">{{ $item['cnt_display'] }}</td>
                                            <td class="text-end align-middle">
                                                @if($item['diferencia'] != 0)
                                                    {{ number_format($item['precio'], 2) }}
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td class="text-end align-middle">
                                                @if($item['diferencia'] != 0)
                                                    <strong class="{{ $item['diferencia'] > 0 ? 'text-success' : 'text-danger' }}">
                                                        {{ number_format(abs($item['total']), 2) }}
                                                    </strong>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Total general -->
                        <div class="p-3">
                            <div class="row g-2">
                                <div class="col-6">
                                    <div class="rounded px-3 py-2 text-center" style="background-color: {{ $totalGeneral >= 0 ? '#198754' : '#dc3545' }};">
                                        <small class="text-white d-block">Total ajuste</small>
                                        <span class="fw-bold fs-5 text-white">Bs. {{ number_format($totalGeneral, 2) }}</span>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="rounded px-3 py-2 text-center" style="background-color: var(--theme-default, #7366ff);">
                                        <small class="text-white d-block">Productos ajustados</small>
                                        <span class="fw-bold fs-5 text-white">{{ count(array_filter($modalAllItems, fn($i) => $i['diferencia'] != 0)) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer bg-light py-2">
                        <div class="d-flex justify-content-between align-items-center w-100 gap-2">
                            <div class="row g-2 flex-grow-1">
                                <div class="col-6">
                                    <div class="rounded px-2 py-1 text-center" style="background-color: #f0f0f0;">
                                        <small class="text-muted d-block" style="font-size:0.7rem;"><i class="fa-solid fa-user me-1"></i>Responsable</small>
                                        <span class="fw-bold text-dark" style="font-size:0.8rem;">{{ $modalData['user'] }}</span>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="rounded px-2 py-1 text-center" style="background-color: #f0f0f0;">
                                        <small class="text-muted d-block" style="font-size:0.7rem;"><i class="fa-solid fa-calendar me-1"></i>Fecha</small>
                                        <span class="fw-bold text-dark" style="font-size:0.8rem;">{{ $modalData['fecha'] }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex gap-1 flex-shrink-0 align-items-center">
                                <button class="btn btn-sm btn-outline-secondary"
                                    wire:click="$set('modalPage', {{ max(1, $modalPage - 1) }})"
                                    @disabled($modalPage <= 1)>
                                    <i class="fa-solid fa-chevron-left"></i>
                                </button>
                                <span class="small text-dark">{{ $modalPage }}/{{ $totalPages }}</span>
                                <button class="btn btn-sm btn-outline-secondary"
                                    wire:click="$set('modalPage', {{ min($totalPages, $modalPage + 1) }})"
                                    @disabled($modalPage >= $totalPages)>
                                    <i class="fa-solid fa-chevron-right"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    @endif
</div>
