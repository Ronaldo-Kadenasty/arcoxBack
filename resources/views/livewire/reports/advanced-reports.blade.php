<div class="row d-flex justify-content-center align-items-center">
    {{-- Pestañas de Reportes Habilitados --}}
    <div class="col-12 mb-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-2 border-bottom">
            <ul class="nav nav-pills gap-1">
                @foreach ($enabledTabs as $key => $meta)
                    <li class="nav-item">
                        <button
                            type="button"
                            wire:click="selectTab('{{ $key }}')"
                            class="nav-link {{ $tab === $key ? 'active' : 'text-dark bg-white border' }}"
                            style="border-radius: 8px; font-weight: 600; font-size: 0.88rem;"
                        >
                            <i class="{{ $meta['icon'] }} me-1"></i> {{ $meta['label'] }}
                        </button>
                    </li>
                @endforeach
            </ul>
            <a href="{{ route('sales-reports') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-left me-1"></i> Volver a Historial
            </a>
        </div>
    </div>

    {{-- Filtros (misma estética que sales-reports y bills) --}}
    <form class="row g-3 align-items-end mb-3">
        <div class="col-auto">
            <label for="udv_id">Unidad de venta (UDV)</label>
            <select wire:model="udv_id" id="udv_id" class="form-control">
                <option value="">Todas</option>
                <option value="almacen">Almacén</option>
                @foreach ($udvs as $udv)
                    <option value="{{ $udv->id }}">{{ $udv->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-auto">
            <label for="from">Fecha inicial</label>
            <input wire:model="from" id="from" type="date" class="form-control">
        </div>

        <div class="col-auto">
            <label for="to">Fecha final</label>
            <input wire:model="to" id="to" type="date" class="form-control">
        </div>

        @if ($tab === 'top_products')
            <div class="col-auto">
                <label for="category_id">Categoría</label>
                <select wire:model="category_id" id="category_id" class="form-control">
                    <option value="">Todas</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto">
                <label for="low_stock_threshold">Stock bajo (&le;)</label>
                <input wire:model.lazy="low_stock_threshold" id="low_stock_threshold" type="number" min="0" class="form-control" style="width: 110px;">
            </div>
        @endif

        @if ($tab === 'clients')
            <div class="col-auto">
                <label for="inactive_days">Inactivos (&gt; días)</label>
                <input wire:model.lazy="inactive_days" id="inactive_days" type="number" min="1" class="form-control" style="width: 110px;">
            </div>
        @endif

        <div class="col-auto d-flex flex-wrap gap-1">
            <button type="button" wire:click="setQuickRange('today')" class="btn btn-outline-secondary btn-sm">Hoy</button>
            <button type="button" wire:click="setQuickRange('7d')" class="btn btn-outline-secondary btn-sm">7 días</button>
            <button type="button" wire:click="setQuickRange('14d')" class="btn btn-outline-secondary btn-sm">14 días</button>
            <button type="button" wire:click="setQuickRange('month')" class="btn btn-outline-secondary btn-sm">Este mes</button>
            <button type="button" wire:click="resetFilters" class="btn btn-dark btn-sm">Resetear</button>
        </div>

        @can('Exportar reporte de ventas')
            <div class="col-auto ms-auto">
                <a
                    href="{{ route('advanced-reports-pdf', [
                        'report' => $tab,
                        'from' => $dates['from_date'],
                        'to' => $dates['to_date'],
                        'udv_id' => $udv_id,
                        'category_id' => $category_id,
                        'low_stock_threshold' => $low_stock_threshold,
                        'inactive_days' => $inactive_days,
                    ]) }}"
                    target="_blank"
                    class="btn btn-primary"
                >
                    <i class="fas fa-file-pdf me-1"></i> Exportar PDF
                </a>
            </div>
        @endcan
    </form>

    {{-- Indicador de carga --}}
    <div class="col-12 text-center my-2" wire:loading>
        <div class="spinner-border text-primary spinner-border-sm" role="status"></div>
        <span class="ms-2 text-muted">Calculando reporte...</span>
    </div>

    <div class="col-12" wire:loading.remove>
        @include('livewire.reports.partials.report-sections')
    </div>

    <script>
        document.addEventListener('livewire:load', function () {
            Livewire.emit('changeLabel', 'images/BARRAHISTORIALDEVENTAS.svg');
        });
    </script>
</div>
