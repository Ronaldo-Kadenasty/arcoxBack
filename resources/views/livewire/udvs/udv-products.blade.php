<div id="udvProductsRoot" class="row d-flex justify-content-center mt-3 px-0">
    <style>
        .udv-compact-btn {
            padding: 0.3rem 0.55rem !important;
            font-size: 0.8rem !important;
            line-height: 1.2 !important;
        }
        .udv-filter-btn {
            padding: 0.35rem 0.7rem !important;
            font-size: 0.8rem !important;
            font-weight: 600 !important;
        }
        .udv-input-compact {
            padding: 0.35rem 0.5rem !important;
            font-size: 0.875rem !important;
        }
        .udv-search-dropdown {
            position: absolute;
            top: calc(100% + 4px);
            left: 0;
            right: 0;
            z-index: 1060;
            max-height: 360px;
            overflow-y: auto;
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.12);
        }
        .udv-search-item {
            cursor: pointer;
            transition: background-color 0.12s ease;
        }
        .udv-search-item:hover,
        .udv-search-item.udv-active-item {
            background-color: #f1f5f9;
        }
        .udv-search-item.udv-out-of-stock {
            opacity: 0.6;
        }
        .udv-row-pending td:first-child {
            box-shadow: inset 3px 0 0 #198754;
        }
        .udv-row-recent {
            background-color: #f0fdf4 !important;
        }
        @media (min-width: 992px) {
            .udv-sticky-search {
                position: sticky;
                top: 0;
                z-index: 1030;
                background-color: #f3f4f6;
                padding-top: 0.35rem;
                padding-bottom: 0.35rem;
            }
            .udv-sticky-search .card {
                box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
            }
            .udv-sticky-table-filter {
                position: sticky;
                top: var(--udv-bar-h, 74px);
                z-index: 1020;
                background: #fff;
                padding-top: 0.65rem;
                padding-bottom: 0.65rem;
                margin-left: -1rem;
                margin-right: -1rem;
                padding-left: 1rem;
                padding-right: 1rem;
                border-bottom: 1px solid #e2e8f0;
            }
            .udv-summary-sticky {
                position: sticky;
                top: calc(var(--udv-bar-h, 74px) + 8px);
                z-index: 1005;
            }
        }
        .udv-back-top {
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
        .udv-meta-line {
            font-size: 0.75rem;
            color: #64748b;
            line-height: 1.3;
        }
        .udv-fw-semibold {
            font-weight: 600;
        }
        .udv-badge-stock-ok {
            background-color: #e8f5e9;
            color: #146c43;
            border: 1px solid #badbcc;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .udv-badge-stock-empty {
            background-color: #fdecea;
            color: #b02a37;
            border: 1px solid #f5c2c7;
            font-size: 0.75rem;
            font-weight: 600;
        }
    </style>

    {{-- Encabezado de UDV + Barra de escaneo y búsqueda activa (sticky en escritorio) --}}
    <div id="udvStickySearchBar" class="col-12 mb-2 px-0 udv-sticky-search">
        <div class="card mb-0">
            <div class="card-body py-2">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-2 mb-2 border-bottom">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="fw-bold text-dark" style="font-size: 0.95rem;">
                            <i class="fas fa-truck me-1 text-secondary"></i>{{ $udv->name }}
                        </span>
                        <span class="udv-meta-line">
                            Vendedor: <strong>{{ $udv->seller ? $udv->seller->name : 'Sin asignar' }}</strong>
                            <span class="mx-1">&middot;</span>
                            Productos: <strong>{{ $counts['all'] }}</strong>
                        </span>
                    </div>
                    @can('Historial de carga')
                    <a href="{{ route('cargo-details', $udv->id) }}" target="_blank" class="btn btn-outline-secondary udv-compact-btn">
                        <i class="fas fa-history me-1"></i> Historial de cargas
                    </a>
                    @endcan
                </div>
                <div class="row g-2 align-items-center">
                    {{-- Escáner código de barras + cantidad rápida --}}
                    <div class="col-12 col-md-5 col-lg-4">
                        <div class="input-group">
                            <span class="input-group-text bg-light text-secondary" title="Escanear código de barras">
                                <i class="fas fa-barcode"></i>
                            </span>
                            <input id="codeUdv"
                                wire:keydown.enter.prevent="ScanCode(document.getElementById('codeUdv').value, 'code')"
                                type="text"
                                class="form-control"
                                placeholder="Escanear código..."
                                autocomplete="off">
                            <input id="scanQtyUdv"
                                wire:model.defer="scanQuantity"
                                type="number"
                                min="1"
                                class="form-control text-center"
                                style="max-width: 72px;"
                                title="Cantidad a cargar al escanear o seleccionar"
                                placeholder="Cant.">
                        </div>
                    </div>

                    {{-- Buscador activo con resultados enriquecidos --}}
                    <div class="col-12 col-md-7 col-lg-8 position-relative" id="udvSearchWrapper">
                        <div class="input-group">
                            <span class="input-group-text bg-light text-secondary">
                                <i class="fas fa-search"></i>
                            </span>
                            <input id="udvActiveSearch"
                                wire:model.debounce.250ms="productSearch"
                                type="text"
                                class="form-control"
                                placeholder="Buscar producto en almacén por nombre, código o categoría..."
                                autocomplete="off">
                            @if (trim($productSearch) !== '')
                            <button type="button" wire:click="clearProductSearch" class="btn btn-outline-secondary udv-compact-btn" title="Limpiar búsqueda">
                                <i class="fas fa-times"></i>
                            </button>
                            @endif
                        </div>

                        @if (trim($productSearch) !== '')
                        <div class="udv-search-dropdown" id="udvSearchDropdown">
                            @if ($searchResults->count() > 0)
                            <div class="list-group list-group-flush">
                                @foreach ($searchResults as $idx => $res)
                                @php
                                    $hasStock = $res['warehouse_stock'] > 0;
                                @endphp
                                <button type="button"
                                    wire:key="udv-res-{{ $res['id'] }}"
                                    wire:click="selectProduct({{ $res['id'] }})"
                                    class="list-group-item list-group-item-action d-flex align-items-center justify-content-between gap-2 py-2 px-3 udv-search-item {{ $idx === 0 ? 'udv-active-item' : '' }} {{ !$hasStock ? 'udv-out-of-stock' : '' }}">
                                    <div class="d-flex align-items-center gap-2 text-start overflow-hidden">
                                        @if (!empty($res['image']))
                                        <img src="{{ asset($res['image']) }}" alt="{{ $res['name'] }}" width="38" height="38" class="rounded flex-shrink-0" style="object-fit: cover;">
                                        @else
                                        <div class="rounded bg-light d-flex align-items-center justify-content-center text-muted flex-shrink-0" style="width: 38px; height: 38px;">
                                            <i class="fas fa-box"></i>
                                        </div>
                                        @endif
                                        <div class="text-truncate">
                                            <div class="udv-fw-semibold text-dark text-truncate" style="font-size: 0.88rem;">
                                                {{ $res['name'] }}
                                            </div>
                                            <div class="udv-meta-line text-truncate">
                                                <span class="badge bg-light text-dark border me-1">
                                                    {{ $res['type'] }}@if ($res['type'] == 'Paquete' && $res['pieces_per_package'] > 0) c/{{ $res['pieces_per_package'] }}@endif
                                                </span>
                                                @if (!empty($res['barcode']))
                                                    <span>{{ $res['barcode'] }}</span>
                                                @endif
                                                @if (!empty($res['category']))
                                                    <span class="mx-1">&middot;</span><span>{{ $res['category'] }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                    <div class="d-flex align-items-center gap-3 flex-shrink-0 text-end">
                                        <div>
                                            <div class="fw-bold text-dark" style="font-size: 0.85rem;">${{ number_format($res['price'], 2) }}</div>
                                            @if ($res['in_udv_qty'] > 0)
                                            <div class="udv-meta-line">
                                                En UDV: <strong>{{ $res['in_udv_qty'] }}</strong>@if ($res['udv_max_stock'] > 0)/{{ $res['udv_max_stock'] }}@endif
                                            </div>
                                            @endif
                                        </div>
                                        <div>
                                            @if ($hasStock)
                                            <span class="badge udv-badge-stock-ok">
                                                Alm: {{ $res['warehouse_stock'] }}
                                            </span>
                                            @else
                                            <span class="badge udv-badge-stock-empty">
                                                Sin stock
                                            </span>
                                            @endif
                                        </div>
                                    </div>
                                </button>
                                @endforeach
                            </div>
                            <div class="px-3 py-1 bg-light border-top d-flex justify-content-between udv-meta-line">
                                <span>Mostrando {{ $searchResults->count() }} coincidencia(s)</span>
                                <span>&uarr;&darr; navegar &middot; Enter agregar &middot; Esc cerrar</span>
                            </div>
                            @else
                            <div class="p-3 text-center text-muted small">
                                No se encontraron productos para &laquo;{{ $productSearch }}&raquo;
                            </div>
                            @endif
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Tabla principal de productos en la UDV --}}
    <div class="col-12 col-lg-9 px-0 pe-lg-3">
        <div class="card col-12">
            <div class="card-body col-12 pt-1">
                <div class="udv-sticky-table-filter mb-2">
                <div class="row g-2 align-items-center">
                    <div class="col-12 col-md-6">
                        <input wire:model.debounce.250ms="search" type="text" class="form-control udv-input-compact" placeholder="Filtrar productos en esta UDV por nombre o código...">
                    </div>
                    <div class="col-12 col-md-6 d-flex flex-wrap justify-content-md-end gap-1">
                        <button type="button" wire:click="setTableFilter('all')"
                            class="btn udv-filter-btn {{ $tableFilter === 'all' ? 'btn-dark' : 'btn-outline-secondary' }}">
                            Todos ({{ $counts['all'] }})
                        </button>
                        <button type="button" wire:click="setTableFilter('pending')"
                            class="btn udv-filter-btn {{ $tableFilter === 'pending' ? 'btn-success' : 'btn-outline-success' }}">
                            Por cargar ({{ $counts['pending'] }})
                        </button>
                        <button type="button" wire:click="setTableFilter('low_stock')"
                            class="btn udv-filter-btn {{ $tableFilter === 'low_stock' ? 'btn-warning text-dark' : 'btn-outline-secondary' }}">
                            Bajo stock ({{ $counts['low_stock'] }})
                        </button>
                    </div>
                </div>
                </div>

                @if ($itemsQuantity > 0)
                @if ($cart->count() > 0)
                <div class="table-responsive mt-2 mb-0">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 56px;"></th>
                                <th>Producto</th>
                                <th class="text-nowrap">Precio</th>
                                <th style="width: 105px;">Cant.</th>
                                <th style="width: 155px;">Max. Stock</th>
                                <th class="text-nowrap">Importe</th>
                                <th class="text-end text-nowrap">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cart as $item)
                            @php
                                $isPending = $item['to_load'] > 0;
                                $isRecent = $lastTouchedProductId === $item['product_id'];
                                $canFillMax = $item['udv_max_stock'] > 0 && $item['quantity'] < $item['udv_max_stock'];
                                $warehouseStock = (int) ($item['warehouse_stock'] ?? 0);
                            @endphp
                            <tr wire:key="udv-row-{{ $item['product_id'] }}"
                                class="{{ $isPending ? 'udv-row-pending' : '' }} {{ $isRecent ? 'udv-row-recent' : '' }}">
                                <td>
                                    @if (!empty($item['image']))
                                    <img src="{{ asset($item['image']) }}" alt="producto" height="44" width="44"
                                        loading="lazy" class="rounded" style="object-fit: cover;" />
                                    @else
                                    <div class="rounded bg-light d-flex align-items-center justify-content-center text-muted" style="width: 44px; height: 44px;">
                                        <i class="fas fa-box"></i>
                                    </div>
                                    @endif
                                </td>
                                <td>
                                    <div class="udv-fw-semibold text-dark" style="font-size: 0.88rem;">
                                        {{ $item['name'] }}
                                        @if ($isPending)
                                            <span class="badge bg-success ms-1">+{{ $item['to_load'] }}</span>
                                        @endif
                                        @if ($isRecent)
                                            <span class="badge bg-light text-success border border-success ms-1" style="font-size: 0.68rem;">Reciente</span>
                                        @endif
                                    </div>
                                    <div class="udv-meta-line mt-1">
                                        <span>
                                            {{ $item['type'] ?? 'Pieza' }}@if (($item['type'] ?? '') == 'Paquete' && !empty($item['pieces_per_package'])) c/{{ $item['pieces_per_package'] }}@endif
                                        </span>
                                        @if (!empty($item['barcode']))
                                            <span class="mx-1">&middot;</span><span>{{ $item['barcode'] }}</span>
                                        @endif
                                        <span class="mx-1">&middot;</span>
                                        <span class="{{ $warehouseStock <= 0 ? 'text-danger udv-fw-semibold' : ($warehouseStock <= 5 ? 'text-warning udv-fw-semibold' : '') }}">
                                            Almacén: {{ $warehouseStock }}
                                        </span>
                                    </div>
                                </td>
                                <td class="text-nowrap">
                                    <small class="udv-fw-semibold">${{ number_format($item['price'], 2) }}</small>
                                </td>
                                <td>
                                    <input type="number" id="udv{{ $item['product_id'] }}"
                                        wire:change="updateQuantity({{ $item['product_id'] }}, $event.target.value)"
                                        class="form-control udv-input-compact text-center"
                                        min="{{ $item['initial_stock'] }}"
                                        value="{{ $item['quantity'] }}"
                                        title="Cantidad total en la UDV (Enter para aplicar)">
                                    @if ($isPending && $item['initial_stock'] > 0)
                                    <div class="udv-meta-line text-center mt-1">Base: {{ $item['initial_stock'] }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-1">
                                        <input type="number" id="udvStock{{ $item['product_id'] }}"
                                            wire:change="updateMaxStock({{ $item['product_id'] }}, $event.target.value)"
                                            value="{{ $item['udv_max_stock'] }}"
                                            min="1"
                                            class="form-control udv-input-compact text-center"
                                            style="width: 72px;"
                                            title="Max. Stock permitido en la UDV">
                                        @if ($canFillMax)
                                        <button type="button"
                                            wire:click="fillToMaxStock({{ $item['product_id'] }})"
                                            class="btn btn-outline-primary udv-compact-btn text-nowrap"
                                            title="Rellenar hasta el Max. Stock ({{ $item['udv_max_stock'] }})">
                                            <i class="fas fa-arrow-up"></i> Max
                                        </button>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-nowrap">
                                    <div class="small udv-fw-semibold">${{ number_format(($item['price'] * $item['quantity']), 2) }}</div>
                                    @if ($isPending)
                                    <div class="text-success" style="font-size: 0.72rem;">+${{ number_format(($item['price'] * $item['to_load']), 2) }}</div>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    <button type="button" class="btn btn-primary udv-compact-btn"
                                        wire:click="decreaseQuantity({{ $item['product_id'] }})"
                                        @if ($item['quantity'] <= $item['initial_stock'] && $item['is_existing']) disabled @endif
                                        title="Restar 1">
                                        <i class="fas fa-minus"></i>
                                    </button>
                                    <button type="button" class="btn btn-primary udv-compact-btn"
                                        wire:click="increaseQuantity({{ $item['product_id'] }})"
                                        title="Sumar 1">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                    @if (!$item['is_existing'])
                                    <button type="button" class="btn btn-danger udv-compact-btn"
                                        wire:click="removeItem({{ $item['product_id'] }})"
                                        title="Quitar producto de la carga">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    @elseif ($isPending)
                                    <button type="button" class="btn btn-outline-danger udv-compact-btn"
                                        wire:click="removeItem({{ $item['product_id'] }})"
                                        title="Deshacer carga pendiente (+{{ $item['to_load'] }})">
                                        <i class="fas fa-undo"></i>
                                    </button>
                                    @else
                                    <button type="button" class="btn btn-outline-secondary udv-compact-btn" disabled
                                        title="Stock ya existente en la UDV">
                                        <i class="fas fa-lock"></i>
                                    </button>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <div class="text-center text-muted py-4">
                    <p class="mb-2">No hay productos que coincidan con el filtro actual.</p>
                    <button type="button" wire:click="setTableFilter('all')" class="btn btn-outline-secondary udv-filter-btn">
                        Ver todos los productos
                    </button>
                </div>
                @endif
                @else
                <h5 class="text-center text-muted py-4">Agregar producto a la unidad</h5>
                @endif

                <div wire:loading.inline wire:target="loadUdv">
                    <h5 class="text-danger text-center mt-3">Cargando unidad...</h5>
                </div>
            </div>
        </div>
    </div>

    {{-- Resumen lateral sticky --}}
    <div class="col-12 col-lg-3 px-0 mt-3 mt-lg-0">
        <div class="card col-12 udv-summary-sticky">
            <div class="card-body col-12">
                <h6 class="text-center fw-bold mb-3">RESUMEN DE STOCK</h6>

                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted small">Total en UDV:</span>
                    <strong>${{ number_format($total, 2) }}</strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted small">Artículos totales:</span>
                    <strong>{{ $itemsQuantity }}</strong>
                </div>

                @if ($pendingToLoad > 0)
                <hr class="my-3">
                <div class="small fw-bold text-success mb-2">CARGA PENDIENTE</div>
                <div class="d-flex justify-content-between mb-1 small">
                    <span class="text-muted">Productos:</span>
                    <strong>{{ $pendingSkus }}</strong>
                </div>
                <div class="d-flex justify-content-between mb-1 small">
                    <span class="text-muted">Unidades por cargar:</span>
                    <strong class="text-success">+{{ $pendingToLoad }}</strong>
                </div>
                <div class="d-flex justify-content-between mb-2 small">
                    <span class="text-muted">Importe carga:</span>
                    <strong class="text-success">${{ number_format($pendingTotal, 2) }}</strong>
                </div>
                @endif

                <div class="d-grid gap-2 mt-4">
                    @if ($pendingToLoad > 0)
                    <button type="button" onclick="confirmLoadUdv({{ $pendingToLoad }}, '{{ number_format($pendingTotal, 2) }}')" wire:loading.attr="disabled" class="btn btn-dark">
                        <i class="fas fa-check me-1"></i> Cargar unidad (+{{ $pendingToLoad }})
                    </button>
                    <button type="button" onclick="confirmCancelUdvLoad()" wire:loading.attr="disabled" class="btn btn-outline-secondary">
                        Cancelar carga
                    </button>
                    @else
                    <div class="text-center text-muted small py-2 border rounded bg-light">
                        Escanea o busca productos para preparar una carga.
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <button type="button" id="udvBackToTop" class="btn btn-dark udv-back-top" title="Volver arriba" onclick="window.scrollTo({ top: 0, behavior: 'smooth' })">
        <i class="fas fa-arrow-up"></i>
    </button>

    <script>
        function updateUdvStickyOffset() {
            const root = document.getElementById('udvProductsRoot');
            const bar = document.getElementById('udvStickySearchBar');
            if (root && bar) {
                root.style.setProperty('--udv-bar-h', bar.offsetHeight + 'px');
            }
        }

        function foco() {
            const input = document.getElementById('codeUdv');
            if (input) input.focus();
        }

        document.addEventListener('livewire:load', function () {
            foco();
            Livewire.emit('backlink', 'udvs');
            updateUdvStickyOffset();

            const bar = document.getElementById('udvStickySearchBar');
            if (bar && typeof ResizeObserver !== 'undefined') {
                new ResizeObserver(updateUdvStickyOffset).observe(bar);
            }
            Livewire.hook('message.processed', updateUdvStickyOffset);
        });

        window.addEventListener('scroll', function () {
            const btn = document.getElementById('udvBackToTop');
            if (!btn) return;
            btn.style.display = window.scrollY > 500 ? 'flex' : 'none';
            btn.style.alignItems = 'center';
            btn.style.justifyContent = 'center';
        }, { passive: true });

        window.addEventListener('resetCodeUdvInput', () => {
            const codeInput = document.querySelector('#codeUdv');
            if (codeInput) {
                codeInput.value = '';
                codeInput.focus();
            }
        });

        window.addEventListener('focusActiveSearch', () => {
            const searchInput = document.querySelector('#udvActiveSearch');
            if (searchInput) {
                searchInput.focus();
            }
        });

        // Navegación con teclado (↑ / ↓ / Enter / Esc) en el desplegable de búsqueda activa
        document.addEventListener('keydown', function (e) {
            const searchInput = document.getElementById('udvActiveSearch');
            const dropdown = document.getElementById('udvSearchDropdown');
            if (!searchInput || document.activeElement !== searchInput || !dropdown) {
                return;
            }

            const items = Array.from(dropdown.querySelectorAll('.udv-search-item'));

            if (e.key === 'Escape') {
                e.preventDefault();
                @this.clearProductSearch();
                return;
            }

            if (items.length === 0) return;

            let activeIdx = items.findIndex(el => el.classList.contains('udv-active-item'));
            if (activeIdx === -1) activeIdx = 0;

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                items[activeIdx].classList.remove('udv-active-item');
                const next = (activeIdx + 1) % items.length;
                items[next].classList.add('udv-active-item');
                items[next].scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                items[activeIdx].classList.remove('udv-active-item');
                const prev = (activeIdx - 1 + items.length) % items.length;
                items[prev].classList.add('udv-active-item');
                items[prev].scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'Enter') {
                e.preventDefault();
                items[activeIdx].click();
            }
        });

        // Cerrar desplegable al hacer clic fuera
        document.addEventListener('click', function (e) {
            const wrapper = document.getElementById('udvSearchWrapper');
            const dropdown = document.getElementById('udvSearchDropdown');
            if (dropdown && wrapper && !wrapper.contains(e.target)) {
                @this.clearProductSearch();
            }
        });

        function confirmLoadUdv(pendingCount, pendingAmount) {
            Swal.fire({
                title: '¿Confirmar carga a la UDV?',
                text: 'Se cargarán +' + pendingCount + ' unidades ($' + pendingAmount + ') desde almacén.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Confirmar carga',
                cancelButtonText: 'Volver',
            }).then((result) => {
                if (result.isConfirmed) {
                    @this.loadUdv();
                }
            });
        }

        function confirmCancelUdvLoad() {
            Swal.fire({
                title: '¿Cancelar carga pendiente?',
                text: 'Se descartarán los cambios no guardados y se restaurará el stock actual de la UDV.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, descartar',
                cancelButtonText: 'Seguir editando',
            }).then((result) => {
                if (result.isConfirmed) {
                    @this.clearCart();
                }
            });
        }
    </script>
</div>
