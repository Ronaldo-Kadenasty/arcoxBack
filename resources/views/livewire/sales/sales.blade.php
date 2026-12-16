<div id="posRoot" class="row d-flex justify-content-center">
    <style>
        .pos-compact-btn {
            padding: 0.3rem 0.55rem !important;
            font-size: 0.8rem !important;
            line-height: 1.2 !important;
        }
        .pos-search-dropdown {
            position: absolute;
            top: calc(100% + 4px);
            left: 0;
            right: 0;
            z-index: 1060;
            max-height: 340px;
            overflow-y: auto;
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.12);
        }
        @media (min-width: 992px) {
            .pos-sticky-search {
                position: sticky;
                top: 0;
                z-index: 1030;
                background-color: #f3f4f6;
                padding-top: 0.35rem;
                padding-bottom: 0.45rem;
            }
            .pos-summary-sticky {
                position: sticky;
                top: calc(var(--pos-bar-h, 68px) + 8px);
                z-index: 1005;
            }
        }
        .pos-search-item {
            cursor: pointer;
            transition: background-color 0.12s ease;
        }
        .pos-search-item:hover,
        .pos-search-item.pos-active-item {
            background-color: #f1f5f9;
        }
        .pos-search-item.pos-out-of-stock {
            opacity: 0.6;
        }
        .pos-meta-line {
            font-size: 0.74rem;
            color: #64748b;
            line-height: 1.3;
        }
        .pos-fw-semibold {
            font-weight: 600;
        }
        .pos-badge-stock-ok {
            background-color: #e8f5e9;
            color: #146c43;
            border: 1px solid #badbcc;
            font-size: 0.74rem;
            font-weight: 600;
        }
        .pos-badge-stock-empty {
            background-color: #fdecea;
            color: #b02a37;
            border: 1px solid #f5c2c7;
            font-size: 0.74rem;
            font-weight: 600;
        }
    </style>

    <div id="posStickySearchBar" class="col-12 mb-2 pos-sticky-search">
        <div class="row g-2 justify-content-center">
            <div class="col-12 col-md-4">
                <div class="input-group">
                    <span class="input-group-text bg-light text-secondary" title="Escanear código de barras">
                        <i class="fas fa-barcode"></i>
                    </span>
                    <input id="barcode"
                        wire:keydown.enter.prevent="ScanCode(document.getElementById('barcode').value, 'code')"
                        type="text"
                        class="form-control"
                        placeholder="Escanear código de barras..."
                        autocomplete="off">
                </div>
            </div>

            <div class="col-12 col-md-8 position-relative" id="posSearchWrapper">
                <div class="input-group">
                    <span class="input-group-text bg-light text-secondary">
                        <i class="fas fa-search"></i>
                    </span>
                    <input id="posActiveSearch"
                        wire:model.debounce.250ms="productSearch"
                        type="text"
                        class="form-control"
                        placeholder="Buscar producto por nombre, código o categoría..."
                        autocomplete="off">
                    @if (trim($productSearch) !== '')
                    <button type="button" wire:click="clearProductSearch" class="btn btn-outline-secondary pos-compact-btn" title="Limpiar búsqueda">
                        <i class="fas fa-times"></i>
                    </button>
                    @endif
                </div>

                @if (trim($productSearch) !== '')
                <div class="pos-search-dropdown" id="posSearchDropdown">
                    @if ($searchResults->count() > 0)
                    <div class="list-group list-group-flush">
                        @foreach ($searchResults as $idx => $res)
                        @php
                            $hasStock = $res['available'] > 0;
                        @endphp
                        <button type="button"
                            wire:key="pos-res-{{ $res['id'] }}"
                            wire:click="selectProduct({{ $res['id'] }})"
                            class="list-group-item list-group-item-action d-flex align-items-center justify-content-between gap-2 py-2 px-3 pos-search-item {{ $idx === 0 ? 'pos-active-item' : '' }} {{ !$hasStock ? 'pos-out-of-stock' : '' }}">
                            <div class="d-flex align-items-center gap-2 text-start overflow-hidden">
                                @if (!empty($res['image']))
                                <img src="{{ asset($res['image']) }}" alt="{{ $res['name'] }}" width="36" height="36" class="rounded flex-shrink-0" style="object-fit: cover;">
                                @else
                                <div class="rounded bg-light d-flex align-items-center justify-content-center text-muted flex-shrink-0" style="width: 36px; height: 36px;">
                                    <i class="fas fa-box"></i>
                                </div>
                                @endif
                                <div class="text-truncate">
                                    <div class="pos-fw-semibold text-dark text-truncate" style="font-size: 0.86rem;">
                                        {{ $res['name'] }}
                                    </div>
                                    <div class="pos-meta-line text-truncate">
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
                                    @if ($res['in_cart_qty'] > 0)
                                    <div class="pos-meta-line">En carrito: <strong>{{ $res['in_cart_qty'] }}</strong></div>
                                    @endif
                                </div>
                                <div>
                                    @if ($hasStock)
                                    <span class="badge pos-badge-stock-ok">Alm: {{ $res['available'] }}</span>
                                    @else
                                    <span class="badge pos-badge-stock-empty">Sin stock</span>
                                    @endif
                                </div>
                            </div>
                        </button>
                        @endforeach
                    </div>
                    <div class="px-3 py-1 bg-light border-top d-flex justify-content-between pos-meta-line">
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

    <div class="col-12 col-md-8">
        @include('livewire.sales.partials.detail')
    </div>

    <div class="col-12 col-md-4">
        <div class="pos-summary-sticky">
            @include('livewire.sales.partials.client')
            @include('livewire.sales.partials.total')
        </div>
    </div>

    <script>
        function updatePosStickyOffset() {
            const root = document.getElementById('posRoot');
            const bar = document.getElementById('posStickySearchBar');
            if (root && bar) {
                root.style.setProperty('--pos-bar-h', bar.offsetHeight + 'px');
            }
        }

        function foco() {
            const el = document.getElementById('barcode');
            if (el) el.focus();
        }

        document.addEventListener('livewire:load', function () {
            Livewire.emit('changeLabel', 'images/BARRAGENERARVENTA.svg');
            foco();
            updatePosStickyOffset();

            const bar = document.getElementById('posStickySearchBar');
            if (bar && typeof ResizeObserver !== 'undefined') {
                new ResizeObserver(updatePosStickyOffset).observe(bar);
            }
            Livewire.hook('message.processed', updatePosStickyOffset);
        });

        window.addEventListener('resetBarcodeInput', () => {
            const el = document.querySelector('#barcode');
            if (el) {
                el.value = '';
                el.focus();
            }
        });

        window.addEventListener('focusPosSearch', () => {
            const el = document.querySelector('#posActiveSearch');
            if (el) el.focus();
        });

        window.addEventListener('syncPosQtyInput', (e) => {
            if (!e.detail) return;
            const input = document.getElementById('r' + e.detail.id);
            if (input) input.value = e.detail.qty;
        });

        document.addEventListener('keydown', function (e) {
            const searchInput = document.getElementById('posActiveSearch');
            const dropdown = document.getElementById('posSearchDropdown');
            if (!searchInput || document.activeElement !== searchInput || !dropdown) {
                return;
            }

            const items = Array.from(dropdown.querySelectorAll('.pos-search-item'));

            if (e.key === 'Escape') {
                e.preventDefault();
                @this.clearProductSearch();
                return;
            }

            if (items.length === 0) return;

            let activeIdx = items.findIndex(el => el.classList.contains('pos-active-item'));
            if (activeIdx === -1) activeIdx = 0;

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                items[activeIdx].classList.remove('pos-active-item');
                const next = (activeIdx + 1) % items.length;
                items[next].classList.add('pos-active-item');
                items[next].scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                items[activeIdx].classList.remove('pos-active-item');
                const prev = (activeIdx - 1 + items.length) % items.length;
                items[prev].classList.add('pos-active-item');
                items[prev].scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'Enter') {
                e.preventDefault();
                items[activeIdx].click();
            }
        });

        document.addEventListener('click', function (e) {
            const wrapper = document.getElementById('posSearchWrapper');
            const dropdown = document.getElementById('posSearchDropdown');
            if (dropdown && wrapper && !wrapper.contains(e.target)) {
                @this.clearProductSearch();
            }
        });

        function applyPromotion(detailId) {
            Swal.fire({
                title: '¿Seguro que desea aplicar esta promoción?',
                showCancelButton: true,
                confirmButtonText: 'Confirmar',
                cancelButtonText: 'Cancelar',
            }).then((result) => {
                if (result.isConfirmed) {
                    @this.addPromotion(detailId);
                }
            });
        }

        function saveSale() {
            Swal.fire({
                title: '¿Desea registrar la venta?',
                showCancelButton: true,
                confirmButtonText: 'Confirmar',
                cancelButtonText: 'Cancelar',
            }).then((result) => {
                if (result.isConfirmed) {
                    @this.saveSale();
                }
            });
        }
    </script>
</div>
