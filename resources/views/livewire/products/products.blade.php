<div id="prodCatalogRoot" class="row d-flex justify-content-center align-items-start px-0">
    <style>
        .prod-compact-btn {
            padding: 0.3rem 0.55rem !important;
            font-size: 0.8rem !important;
            line-height: 1.2 !important;
        }
        .prod-pill-btn {
            padding: 0.35rem 0.7rem !important;
            font-size: 0.8rem !important;
            font-weight: 600 !important;
        }
        .prod-input-compact {
            padding: 0.42rem 0.65rem !important;
            font-size: 0.875rem !important;
        }
        .prod-meta-line {
            font-size: 0.74rem;
            color: #64748b;
            line-height: 1.3;
        }
        .prod-desc-truncate {
            max-width: 340px;
            font-size: 0.74rem;
            color: #94a3b8;
        }
        .prod-badge-out {
            background-color: #fdecea;
            color: #b02a37;
            border: 1px solid #f5c2c7;
        }
        .prod-badge-low {
            background-color: #fff3cd;
            color: #997404;
            border: 1px solid #ffecb5;
        }
        .prod-badge-ok {
            background-color: #e8f5e9;
            color: #146c43;
            border: 1px solid #badbcc;
        }
        .prod-badge-loss {
            background-color: #fdecea;
            color: #b02a37;
            border: 1px solid #f5c2c7;
        }
        .prod-table {
            width: 100%;
        }
        @media (min-width: 992px) {
            .prod-sticky-filters {
                position: sticky;
                top: 0;
                z-index: 1030;
                background-color: #f3f4f6;
                padding-top: 0.35rem;
                padding-bottom: 0.35rem;
            }
            .prod-sticky-filters .card {
                box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
            }
            .prod-table-wrap {
                overflow-x: visible !important;
            }
            .prod-table thead th {
                position: sticky;
                top: var(--prod-bar-h, 132px);
                z-index: 1015;
                box-shadow: 0 1px 0 #e2e8f0;
            }
        }
        .prod-back-top {
            position: fixed;
            bottom: 24px;
            right: 24px;
            z-index: 1040;
            display: none;
            width: 40px;
            height: 40px;
            border-radius: 50% !important;
            padding: 0 !important;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.2);
        }
    </style>

    {{-- Filtros y acciones principales (sticky en escritorio) --}}
    <div id="prodStickyFilterBar" class="col-12 px-0 mb-2 prod-sticky-filters">
        <div class="card mb-0">
            <div class="card-body py-2">
                <form class="row g-2 align-items-end" onsubmit="return false;">
                    <div class="col-12 col-md-4 col-lg-3">
                        <label for="productSearchInput" class="small">Buscar producto o código</label>
                        <input id="productSearchInput" wire:model.debounce.250ms="product" type="text" class="form-control prod-input-compact" placeholder="Nombre o código de barras...">
                    </div>
                    <div class="col-6 col-md-4 col-lg-2">
                        <label for="categoryFilter" class="small">Categoría</label>
                        <select id="categoryFilter" wire:model="category_id" class="form-control prod-input-compact">
                            <option value="">Todas</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-4 col-lg-3">
                        <label for="providerFilter" class="small">Proveedor</label>
                        <select id="providerFilter" wire:model="provider_id" class="form-control prod-input-compact">
                            <option value="">Todos</option>
                            @foreach ($providers as $provider)
                                <option value="{{ $provider->id }}">{{ $provider->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-6 col-lg-2">
                        <label for="typeFilter" class="small">Presentación</label>
                        <select id="typeFilter" wire:model="typeFilter" class="form-control prod-input-compact">
                            <option value="">Todas</option>
                            <option value="piece">Pieza</option>
                            <option value="package">Paquete</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-6 col-lg-2">
                        <label for="sortByFilter" class="small">Ordenar por</label>
                        <select id="sortByFilter" wire:model="sortBy" class="form-control prod-input-compact">
                            <option value="recent">Más recientes</option>
                            <option value="stock_asc">Menor existencia</option>
                            <option value="stock_desc">Mayor existencia</option>
                            <option value="name_asc">Nombre (A-Z)</option>
                        </select>
                    </div>
                </form>

                {{-- Franja única de contadores clicables + acciones --}}
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2 pt-2 border-top">
                    <div class="d-flex flex-wrap align-items-center gap-1">
                        <button type="button" wire:click="setStockFilter('')"
                            class="btn prod-pill-btn {{ $stockFilter === '' ? 'btn-dark' : 'btn-outline-secondary' }}">
                            Todos ({{ $stockCounts['all'] }})
                        </button>
                        <button type="button" wire:click="setStockFilter('out')"
                            class="btn prod-pill-btn {{ $stockFilter === 'out' ? 'btn-danger' : 'btn-outline-danger' }}">
                            Sin stock ({{ $stockCounts['out'] }})
                        </button>
                        <button type="button" wire:click="setStockFilter('low')"
                            class="btn prod-pill-btn {{ $stockFilter === 'low' ? 'btn-warning text-dark' : 'btn-outline-secondary' }}">
                            Stock bajo &le; 10 ({{ $stockCounts['low'] }})
                        </button>
                        @if ($hasActiveFilters)
                            <button type="button" wire:click="resetFilters" class="btn btn-link btn-sm text-secondary text-decoration-none ms-1">
                                <i class="fas fa-undo me-1"></i>Limpiar filtros
                            </button>
                        @endif
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        @can('Crear productos')
                            <a href="{{ route('add-product') }}" class="btn btn-primary prod-pill-btn">
                                <i class="fas fa-plus me-1"></i>Crear producto
                            </a>
                            <a href="{{ route('load-product-inventory') }}" class="btn btn-primary prod-pill-btn">
                                <i class="fas fa-boxes me-1"></i>Cargar Inventario
                            </a>
                        @endcan
                        @can('Historial de carga')
                            <a href="{{ route('cargo-details', 'general') }}" class="btn btn-outline-primary prod-pill-btn">
                                <i class="fas fa-history me-1"></i>Historial de carga
                            </a>
                        @endcan
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Tabla compacta de 6 columnas con encabezado fijo y scroll infinito --}}
    <div class="col-12 px-0">
        <div class="card">
            <div class="card-body py-2 px-3">
                <div class="table-responsive prod-table-wrap mt-1 mb-2">
                    <table class="table table-hover align-middle mb-0 prod-table">
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th class="text-nowrap">Existencia</th>
                                <th class="text-nowrap">Precio / Costo</th>
                                <th>Proveedor</th>
                                <th class="text-center text-nowrap">Mermas</th>
                                <th class="text-end text-nowrap">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($products as $item)
                                @php
                                    $displayQty = $item->type == 'Paquete' ? (int) $item->total_package : (int) $item->stock;
                                    $qtyBadgeClass = $displayQty <= 0 ? 'prod-badge-out' : ($displayQty <= 10 ? 'prod-badge-low' : 'prod-badge-ok');
                                    $inUdvQty = (int) ($udvStockMap[$item->id] ?? 0);
                                    $netCost = (float) $item->net_cost;
                                    $price = (float) $item->price;
                                    $isBelowCost = $netCost > 0 && $price > 0 && $price < $netCost;
                                    $marginPct = ($netCost > 0 && $price > 0) ? round((($price - $netCost) / $netCost) * 100) : null;
                                    $lossesTotal = (int) ($item->losses_sum_loss ?? 0);
                                @endphp
                                <tr wire:key="prod-row-{{ $item->id }}">
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            @if (!empty($item->image))
                                                <img class="rounded border flex-shrink-0" width="46" height="46" src="{{ asset($item->image) }}" alt="{{ $item->name }}" loading="lazy" style="object-fit: cover;">
                                            @else
                                                <div class="rounded bg-light border d-flex align-items-center justify-content-center text-muted flex-shrink-0" style="width: 46px; height: 46px;">
                                                    <i class="fas fa-box"></i>
                                                </div>
                                            @endif
                                            <div class="min-w-0">
                                                <div class="fw-bold text-dark" style="font-size: 0.88rem; line-height: 1.25;">
                                                    {{ $item->name }}
                                                </div>
                                                <div class="prod-meta-line mt-1">
                                                    <span class="badge bg-light text-dark border me-1">
                                                        {{ $item->type }}@if ($item->type == 'Paquete' && $item->pieces_per_package) c/{{ $item->pieces_per_package }}@endif
                                                    </span>
                                                    <span>{{ $item->category ? $item->category->name : 'Sin categoría' }}</span>
                                                    @if (!empty($item->barcode))
                                                        <span class="mx-1">&middot;</span><span>{{ $item->barcode }}</span>
                                                    @endif
                                                </div>
                                                @if (!empty($item->description))
                                                    <div class="text-truncate prod-desc-truncate" title="{{ $item->description }}">
                                                        {{ $item->description }}
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-nowrap">
                                        <span class="badge {{ $qtyBadgeClass }}" style="font-size: 0.78rem;">
                                            {{ $displayQty }} {{ $item->type == 'Paquete' ? 'paq.' : 'pzas' }}
                                        </span>
                                        @if ($item->type == 'Paquete')
                                            <div class="prod-meta-line mt-1">{{ (int) $item->stock }} pzas</div>
                                        @endif
                                        @if ($inUdvQty > 0 || $displayQty <= 0)
                                            <div class="prod-meta-line {{ $inUdvQty <= 0 && $displayQty <= 0 ? 'text-danger' : '' }}">
                                                En UDVs: <strong>{{ $inUdvQty }}</strong>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="text-nowrap">
                                        <div class="fw-bold text-dark" style="font-size: 0.88rem;">
                                            ${{ number_format($price, 2) }}
                                            @if ($isBelowCost)
                                                <span class="badge prod-badge-out ms-1" style="font-size: 0.68rem;" title="El precio de venta es menor que el costo neto">Bajo costo</span>
                                            @elseif ($marginPct !== null)
                                                <span class="text-muted fw-normal" style="font-size: 0.72rem;">(+{{ $marginPct }}%)</span>
                                            @endif
                                        </div>
                                        <div class="prod-meta-line">
                                            Costo: ${{ number_format($netCost, 2) }}
                                        </div>
                                    </td>
                                    <td>
                                        @if ($item->provider)
                                            <div class="small fw-bold text-dark text-truncate" style="max-width: 150px;" title="{{ $item->provider->name }}">
                                                {{ $item->provider->name }}
                                            </div>
                                            <div class="prod-meta-line">Últ: ${{ number_format((float) $item->last_price, 2) }}</div>
                                        @else
                                            <span class="prod-meta-line">—</span>
                                        @endif
                                    </td>
                                    <td class="text-center text-nowrap">
                                        @if ($lossesTotal > 0)
                                            <span class="badge prod-badge-loss">{{ $lossesTotal }}</span>
                                        @else
                                            <span class="prod-meta-line">0</span>
                                        @endif
                                    </td>
                                    <td class="text-end text-nowrap">
                                        @can('Editar productos')
                                            <a href="{{ route('edit-product', $item->id) }}" class="btn btn-primary prod-compact-btn" title="Editar producto">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        @endcan
                                        @can('Agregar mermas')
                                            <a href="{{ route('losses', $item->id) }}" class="btn btn-outline-primary prod-compact-btn" title="Ver y registrar mermas">
                                                <i class="fas fa-exclamation-triangle"></i>
                                            </a>
                                        @endcan
                                        @can('Eliminar productos')
                                            <button type="button" onclick="deleteProduct({{ \Illuminate\Support\Js::from($item->name) }}, {{ $item->id }})" class="btn btn-danger prod-compact-btn" title="Eliminar producto">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        No se encontraron productos con los filtros seleccionados.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Pie de scroll infinito + estado de carga --}}
                @if ($filteredTotal > 0)
                    <div id="prodScrollSentinel" data-has-more="{{ $hasMore ? '1' : '0' }}" class="d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 px-1 border-top">
                        <div class="prod-meta-line">
                            Mostrando <strong>{{ $products->count() }}</strong> de <strong>{{ $filteredTotal }}</strong> producto(s)
                            <span wire:loading wire:target="loadMore, showAll" class="ms-2 text-primary">
                                <span class="spinner-border spinner-border-sm me-1" role="status"></span>Cargando más...
                            </span>
                        </div>
                        @if ($hasMore)
                            <div class="d-flex gap-2">
                                <button type="button" wire:click="loadMore" wire:loading.attr="disabled" class="btn btn-outline-secondary prod-compact-btn">
                                    Cargar más (+{{ \App\Http\Livewire\Products\Products::PAGE_STEP }})
                                </button>
                                <button type="button" wire:click="showAll" wire:loading.attr="disabled" class="btn btn-link btn-sm text-secondary text-decoration-none">
                                    Ver todos ({{ $filteredTotal }})
                                </button>
                            </div>
                        @else
                            <span class="prod-meta-line">Fin del listado</span>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Botón discreto para volver arriba --}}
    <button type="button" id="prodBackToTop" class="btn btn-dark prod-back-top" title="Volver arriba" onclick="window.scrollTo({ top: 0, behavior: 'smooth' })">
        <i class="fas fa-arrow-up"></i>
    </button>

    <script>
        (function () {
            let prodObserver = null;
            let prodLoadingMore = false;

            function setupInfiniteScroll() {
                if (prodObserver) {
                    prodObserver.disconnect();
                }

                const sentinel = document.getElementById('prodScrollSentinel');
                if (!sentinel || sentinel.dataset.hasMore !== '1') {
                    return;
                }

                prodObserver = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting && !prodLoadingMore && sentinel.dataset.hasMore === '1') {
                            prodLoadingMore = true;
                            @this.loadMore();
                        }
                    });
                }, { rootMargin: '250px' });

                prodObserver.observe(sentinel);
            }

            function updateProdStickyOffset() {
                const root = document.getElementById('prodCatalogRoot');
                const bar = document.getElementById('prodStickyFilterBar');
                if (root && bar) {
                    root.style.setProperty('--prod-bar-h', bar.offsetHeight + 'px');
                }
            }

            document.addEventListener('livewire:load', function () {
                Livewire.emit('changeLabel', 'images/BARRAALMACEN.svg');
                updateProdStickyOffset();
                setupInfiniteScroll();

                const bar = document.getElementById('prodStickyFilterBar');
                if (bar && typeof ResizeObserver !== 'undefined') {
                    new ResizeObserver(updateProdStickyOffset).observe(bar);
                }

                Livewire.hook('message.processed', function () {
                    prodLoadingMore = false;
                    updateProdStickyOffset();
                    setupInfiniteScroll();
                });
            });

            window.addEventListener('scroll', function () {
                const btn = document.getElementById('prodBackToTop');
                if (!btn) return;
                btn.style.display = window.scrollY > 500 ? 'flex' : 'none';
                btn.style.alignItems = 'center';
                btn.style.justifyContent = 'center';
            }, { passive: true });
        })();

        function deleteProduct(productName, productId) {
            Swal.fire({
                title: `¿Desea eliminar el producto: ${productName}?`,
                html: '<span class="text-danger">El producto se eliminará del <b>almacén</b> y de las <b>UDVs</b>.<br>Si el producto ya tiene ventas históricas, el sistema bloqueará su eliminación para proteger el historial.</span>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Confirmar eliminación',
                cancelButtonText: 'Cancelar',
            }).then((result) => {
                if (result.isConfirmed) {
                    @this.deleteProduct(productId);
                }
            });
        }
    </script>
</div>
