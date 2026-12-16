<div id="invLoadRoot" class="row d-flex justify-content-center mt-3 px-0">
    <style>
        .inv-compact-btn {
            padding: 0.3rem 0.55rem !important;
            font-size: 0.8rem !important;
            line-height: 1.2 !important;
        }
        .inv-input-compact {
            padding: 0.35rem 0.5rem !important;
            font-size: 0.875rem !important;
        }
        .inv-search-dropdown {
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
        .inv-search-item {
            cursor: pointer;
            transition: background-color 0.12s ease;
        }
        .inv-search-item:hover,
        .inv-search-item.inv-active-item {
            background-color: #f1f5f9;
        }
        .inv-meta-line {
            font-size: 0.74rem;
            color: #64748b;
            line-height: 1.3;
        }
        .inv-fw-semibold {
            font-weight: 600;
        }
        @media (min-width: 992px) {
            .inv-sticky-search {
                position: sticky;
                top: 0;
                z-index: 1030;
                background-color: #f3f4f6;
                padding-top: 0.35rem;
                padding-bottom: 0.35rem;
            }
            .inv-sticky-search .card {
                box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
            }
            .inv-summary-sticky {
                position: sticky;
                top: calc(var(--inv-bar-h, 74px) + 8px);
                z-index: 1005;
            }
        }
        .inv-cost-missing {
            border-color: #f59e0b !important;
            background-color: #fffbeb !important;
        }
    </style>

    {{-- Encabezado --}}
    <div class="col-12 mb-3 px-0">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-1">
            <div>
                <h5 class="mb-0 fw-bold text-dark">
                    <i class="fas fa-boxes me-2 text-secondary"></i>Cargar Inventario al Almacén
                </h5>
                <div class="inv-meta-line mt-1">
                    Selecciona proveedor y flete, escanea o busca productos e ingresa el costo de compra de factura.
                </div>
            </div>
            @can('Historial de carga')
            <div>
                <a href="{{ route('cargo-details', 'general') }}" target="_blank" class="btn btn-outline-secondary inv-compact-btn">
                    <i class="fas fa-history me-1"></i> Historial de cargas
                </a>
            </div>
            @endcan
        </div>
    </div>

    {{-- Proveedor y Flete --}}
    <div class="col-12 mb-2 px-0">
        <div class="card">
            <div class="card-body py-2">
                <div class="row g-2">
                    <div class="col-12 col-md-6">
                        <label for="provider_id" class="small">Proveedor</label>
                        <select id="provider_id" wire:model="provider_id" class="@error('provider_id') is-invalid @enderror form-control">
                            <option value="">Selecciona un proveedor</option>
                            @foreach ($providers as $provider)
                                <option value="{{ $provider->id }}">{{ $provider->name }}</option>
                            @endforeach
                        </select>
                        @error('provider_id')
                            <span class="invalid-feedback" role="alert">
                                <strong style="color:red!important">{{ $message }}</strong>
                            </span>
                        @enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="bills" class="small">Costo de Flete ($)</label>
                        <input id="bills" wire:model.debounce.250ms="bills" type="number" min="0" step="0.01" class="@error('bills') is-invalid @enderror form-control" placeholder="0.00">
                        @error('bills')
                            <span class="invalid-feedback" role="alert">
                                <strong style="color:red!important">{{ $message }}</strong>
                            </span>
                        @enderror
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Buscador activo y escáner (sticky en escritorio) --}}
    <div id="invStickySearchBar" class="col-12 mb-2 px-0 inv-sticky-search">
        <div class="card mb-0">
            <div class="card-body py-2">
                <div class="row g-2 align-items-center">
                    {{-- Escáner + cantidad rápida --}}
                    <div class="col-12 col-md-5 col-lg-4">
                        <div class="input-group">
                            <span class="input-group-text bg-light text-secondary" title="Escanear código de barras">
                                <i class="fas fa-barcode"></i>
                            </span>
                            <input id="codeLoadProductInventory"
                                wire:keydown.enter.prevent="ScanCode(document.getElementById('codeLoadProductInventory').value, 'code')"
                                type="text"
                                class="form-control"
                                placeholder="Escanear código..."
                                autocomplete="off">
                            <input id="scanQtyInv"
                                wire:model.defer="scanQuantity"
                                type="number"
                                min="1"
                                class="form-control text-center"
                                style="max-width: 72px;"
                                title="Cantidad al escanear o seleccionar"
                                placeholder="Cant.">
                        </div>
                    </div>

                    {{-- Buscador activo con resultados enriquecidos --}}
                    <div class="col-12 col-md-7 col-lg-8 position-relative" id="invSearchWrapper">
                        <div class="input-group">
                            <span class="input-group-text bg-light text-secondary">
                                <i class="fas fa-search"></i>
                            </span>
                            <input id="invActiveSearch"
                                wire:model.debounce.250ms="productSearch"
                                type="text"
                                class="form-control"
                                placeholder="Buscar producto por nombre, código o categoría..."
                                autocomplete="off">
                            @if (trim($productSearch) !== '')
                            <button type="button" wire:click="clearProductSearch" class="btn btn-outline-secondary inv-compact-btn" title="Limpiar búsqueda">
                                <i class="fas fa-times"></i>
                            </button>
                            @endif
                        </div>

                        @if (trim($productSearch) !== '')
                        <div class="inv-search-dropdown" id="invSearchDropdown">
                            @if ($searchResults->count() > 0)
                            <div class="list-group list-group-flush">
                                @foreach ($searchResults as $idx => $res)
                                <button type="button"
                                    wire:key="inv-res-{{ $res['id'] }}"
                                    wire:click="selectProduct({{ $res['id'] }})"
                                    class="list-group-item list-group-item-action d-flex align-items-center justify-content-between gap-2 py-2 px-3 inv-search-item {{ $idx === 0 ? 'inv-active-item' : '' }}">
                                    <div class="d-flex align-items-center gap-2 text-start overflow-hidden">
                                        @if (!empty($res['image']))
                                        <img src="{{ asset($res['image']) }}" alt="{{ $res['name'] }}" width="38" height="38" class="rounded flex-shrink-0" style="object-fit: cover;">
                                        @else
                                        <div class="rounded bg-light d-flex align-items-center justify-content-center text-muted flex-shrink-0" style="width: 38px; height: 38px;">
                                            <i class="fas fa-box"></i>
                                        </div>
                                        @endif
                                        <div class="text-truncate">
                                            <div class="inv-fw-semibold text-dark text-truncate" style="font-size: 0.88rem;">
                                                {{ $res['name'] }}
                                            </div>
                                            <div class="inv-meta-line text-truncate">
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
                                            @if ($res['last_price'] > 0)
                                            <div class="inv-fw-semibold text-dark" style="font-size: 0.82rem;">Últ: ${{ number_format($res['last_price'], 2) }}</div>
                                            @else
                                            <div class="inv-meta-line">Sin últ. costo</div>
                                            @endif
                                            <div class="inv-meta-line">
                                                Alm: <strong>{{ $res['current_stock'] }}</strong>
                                                @if ($res['in_cart_qty'] > 0)
                                                    <span class="text-success ms-1">(+{{ $res['in_cart_qty'] }})</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </button>
                                @endforeach
                            </div>
                            <div class="px-3 py-1 bg-light border-top d-flex justify-content-between inv-meta-line">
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

    {{-- Tabla de productos por ingresar --}}
    <div class="col-12 col-lg-9 px-0 pe-lg-3">
        <div class="card col-12">
            <div class="card-body col-12">
                @if ($itemsQuantity > 0)
                <div class="table-responsive mt-0 mb-0">
                    <table class="table table-striped align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 56px;"></th>
                                <th>Producto</th>
                                <th style="width: 145px;">Costo factura ($)</th>
                                <th style="width: 96px;">Cant.</th>
                                <th class="text-nowrap">Importe</th>
                                <th class="text-end text-nowrap">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cart as $item)
                            @php
                                $lastPrice = (float) ($item->attributes->last_price ?? 0);
                                $unitCost = (float) $item->price;
                                $lineSubtotal = $unitCost * (int) $item->quantity;
                                $estimatedNet = null;
                                if ($unitCost > 0 && $total > 0) {
                                    $share = ($lineSubtotal / $total) * $freightValue;
                                    $estimatedNet = ($lineSubtotal + $share) / max(1, (int) $item->quantity);
                                }
                            @endphp
                            <tr wire:key="inv-row-{{ $item->id }}">
                                <td>
                                    @if (!empty($item->attributes->image))
                                    <img src="{{ asset($item->attributes->image) }}" alt="{{ $item->name }}" height="44" width="44" class="rounded" loading="lazy" style="object-fit: cover;" />
                                    @else
                                    <div class="rounded bg-light d-flex align-items-center justify-content-center text-muted" style="width: 44px; height: 44px;">
                                        <i class="fas fa-box"></i>
                                    </div>
                                    @endif
                                </td>
                                <td>
                                    <div class="inv-fw-semibold text-dark" style="font-size: 0.88rem;">{{ $item->name }}</div>
                                    <div class="inv-meta-line">
                                        <span>
                                            {{ $item->attributes->type ?? 'Pieza' }}@if (($item->attributes->type ?? '') == 'Paquete' && !empty($item->attributes->pieces_per_package)) c/{{ $item->attributes->pieces_per_package }}@endif
                                        </span>
                                        @if (!empty($item->attributes->barcode))
                                            <span class="mx-1">&middot;</span><span>{{ $item->attributes->barcode }}</span>
                                        @endif
                                        <span class="mx-1">&middot;</span>
                                        <span>Actual: {{ (int) ($item->attributes->current_stock ?? 0) }}</span>
                                    </div>
                                </td>
                                <td>
                                    <input type="number"
                                        id="netCost{{ $item->id }}"
                                        wire:key="inv-cost-{{ $item->id }}-{{ $unitCost }}"
                                        wire:change="updatePrice({{ $item->id }}, $event.target.value)"
                                        min="0"
                                        step="0.01"
                                        value="{{ $unitCost > 0 ? $unitCost : '' }}"
                                        placeholder="{{ $lastPrice > 0 ? number_format($lastPrice, 2) : '0.00' }}"
                                        class="form-control inv-input-compact text-end {{ $unitCost <= 0 ? 'inv-cost-missing' : '' }}"
                                        title="Ingresa el costo de compra de factura (sugerencia: último costo)">
                                    <div class="inv-meta-line mt-1 text-end">
                                        @if ($estimatedNet !== null && $freightValue > 0)
                                            Neto c/flete: <strong>${{ number_format($estimatedNet, 2) }}</strong>
                                        @elseif ($lastPrice > 0)
                                            Últ. costo: ${{ number_format($lastPrice, 2) }}
                                        @else
                                            Capturar costo
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <input type="number"
                                        id="load{{ $item->id }}"
                                        wire:key="inv-qty-{{ $item->id }}-{{ $item->quantity }}"
                                        wire:change="updateQuantity({{ $item->id }}, {{ $unitCost }}, $event.target.value)"
                                        min="1"
                                        class="form-control inv-input-compact text-center"
                                        value="{{ $item->quantity }}">
                                </td>
                                <td class="text-nowrap">
                                    <small class="inv-fw-semibold">${{ number_format($lineSubtotal, 2) }}</small>
                                </td>
                                <td class="text-end text-nowrap">
                                    <button type="button" class="btn btn-primary inv-compact-btn" wire:click="decreaseQuantity({{ $item->id }}, {{ $unitCost }})" title="Restar 1"><i class="fas fa-minus"></i></button>
                                    <button type="button" class="btn btn-primary inv-compact-btn" wire:click="increaseQuantity({{ $item->id }}, {{ $unitCost }})" title="Sumar 1"><i class="fas fa-plus"></i></button>
                                    <button type="button" class="btn btn-danger inv-compact-btn" wire:click="removeItem({{ $item->id }})" title="Quitar producto"><i class="fas fa-trash"></i></button>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <h5 class="text-center text-muted py-4">Agregar productos al almacén</h5>
                @endif

                <div wire:loading.inline wire:target="loadInventory">
                    <h5 class="text-danger text-center mt-3">Cargando inventario al almacén...</h5>
                </div>
            </div>
        </div>
    </div>

    {{-- Resumen lateral sticky --}}
    <div class="col-12 col-lg-3 px-0 mt-3 mt-lg-0">
        <div class="card col-12 inv-summary-sticky">
            <div class="card-body col-12">
                <h6 class="text-center fw-bold mb-3">RESUMEN DE CARGA</h6>

                <div class="d-flex justify-content-between mb-1 small">
                    <span class="text-muted">Subtotal mercancía:</span>
                    <strong>${{ number_format($total, 2) }}</strong>
                </div>
                <div class="d-flex justify-content-between mb-1 small">
                    <span class="text-muted">Flete:</span>
                    <strong>${{ number_format($freightValue, 2) }}</strong>
                </div>
                <hr class="my-2">
                <div class="d-flex justify-content-between mb-2">
                    <span class="small fw-bold">Inversión total:</span>
                    <strong>${{ number_format($grandTotal, 2) }}</strong>
                </div>
                <div class="d-flex justify-content-between mb-2 small">
                    <span class="text-muted">Artículos:</span>
                    <strong>{{ $itemsQuantity }}</strong>
                </div>

                @if ($itemsQuantity > 0 && $missingCostCount > 0)
                <div class="alert alert-warning py-2 px-2 small mb-3">
                    <i class="fas fa-exclamation-triangle me-1"></i>
                    Falta capturar costo en <strong>{{ $missingCostCount }}</strong> producto(s).
                </div>
                @endif

                <div class="d-grid gap-2 mt-3">
                    @if ($itemsQuantity > 0)
                    <button type="button"
                        onclick="loadProducts()"
                        wire:loading.attr="disabled"
                        @if ($missingCostCount > 0 || $total <= 0) disabled @endif
                        class="btn btn-dark">
                        <i class="fas fa-check me-1"></i> Cargar Almacén
                    </button>
                    <button type="button" onclick="confirmCancelInvLoad()" wire:loading.attr="disabled" class="btn btn-outline-secondary">
                        Cancelar carga
                    </button>
                    @else
                    <div class="text-center text-muted small py-2 border rounded bg-light">
                        Escanea o busca productos para ingresar inventario.
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <script>
        function updateInvStickyOffset() {
            const root = document.getElementById('invLoadRoot');
            const bar = document.getElementById('invStickySearchBar');
            if (root && bar) {
                root.style.setProperty('--inv-bar-h', bar.offsetHeight + 'px');
            }
        }

        function foco() {
            const el = document.getElementById('codeLoadProductInventory');
            if (el) el.focus();
        }

        document.addEventListener('livewire:load', function () {
            foco();
            Livewire.emit('backlink', 'products');
            updateInvStickyOffset();

            const bar = document.getElementById('invStickySearchBar');
            if (bar && typeof ResizeObserver !== 'undefined') {
                new ResizeObserver(updateInvStickyOffset).observe(bar);
            }
            Livewire.hook('message.processed', updateInvStickyOffset);
        });

        window.addEventListener('resetCodeLoadProductInventory', () => {
            const el = document.querySelector('#codeLoadProductInventory');
            if (el) {
                el.value = '';
                el.focus();
            }
        });

        window.addEventListener('focusInvSearch', () => {
            const el = document.querySelector('#invActiveSearch');
            if (el) el.focus();
        });

        window.addEventListener('syncInvCostInput', (e) => {
            if (!e.detail) return;
            const input = document.getElementById('netCost' + e.detail.id);
            if (input) input.value = e.detail.cost;
        });

        document.addEventListener('keydown', function (e) {
            const searchInput = document.getElementById('invActiveSearch');
            const dropdown = document.getElementById('invSearchDropdown');
            if (!searchInput || document.activeElement !== searchInput || !dropdown) {
                return;
            }

            const items = Array.from(dropdown.querySelectorAll('.inv-search-item'));

            if (e.key === 'Escape') {
                e.preventDefault();
                @this.clearProductSearch();
                return;
            }

            if (items.length === 0) return;

            let activeIdx = items.findIndex(el => el.classList.contains('inv-active-item'));
            if (activeIdx === -1) activeIdx = 0;

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                items[activeIdx].classList.remove('inv-active-item');
                const next = (activeIdx + 1) % items.length;
                items[next].classList.add('inv-active-item');
                items[next].scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                items[activeIdx].classList.remove('inv-active-item');
                const prev = (activeIdx - 1 + items.length) % items.length;
                items[prev].classList.add('inv-active-item');
                items[prev].scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'Enter') {
                e.preventDefault();
                items[activeIdx].click();
            }
        });

        document.addEventListener('click', function (e) {
            const wrapper = document.getElementById('invSearchWrapper');
            const dropdown = document.getElementById('invSearchDropdown');
            if (dropdown && wrapper && !wrapper.contains(e.target)) {
                @this.clearProductSearch();
            }
        });

        function loadProducts() {
            Swal.fire({
                title: '¿Confirmar carga al almacén?',
                text: 'Se actualizarán las existencias y costos de los productos seleccionados.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Confirmar',
                cancelButtonText: 'Cancelar',
            }).then((result) => {
                if (result.isConfirmed) {
                    @this.loadInventory();
                }
            });
        }

        function confirmCancelInvLoad() {
            Swal.fire({
                title: '¿Cancelar carga pendiente?',
                text: 'Se vaciará la lista actual sin guardar cambios.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, cancelar',
                cancelButtonText: 'Volver',
            }).then((result) => {
                if (result.isConfirmed) {
                    @this.clearCart();
                }
            });
        }
    </script>
</div>
