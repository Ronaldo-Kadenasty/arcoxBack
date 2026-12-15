<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\Category;
use App\Models\ExpenseDetails;
use App\Models\Loss;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Udv;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AdvancedReportService
{
    public function normalizeDates(?string $from, ?string $to): array
    {
        $fromDate = $from ? Carbon::parse($from)->format('Y-m-d') : Carbon::now()->subDays(13)->format('Y-m-d');
        $toDate = $to ? Carbon::parse($to)->format('Y-m-d') : Carbon::now()->format('Y-m-d');

        if ($fromDate > $toDate) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }

        return [
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'from_dt' => $fromDate . ' 00:00:00',
            'to_dt' => $toDate . ' 23:59:59',
        ];
    }

    /**
     * 1. Corte de Caja / Liquidación por UDV
     */
    public function cashCut(string $fromDt, string $toDt, $udvId = null): array
    {
        $udvsQuery = Udv::with('seller')->orderBy('name');
        if ($udvId && strtolower((string) $udvId) !== 'almacen') {
            $udvsQuery->where('id', $udvId);
        }
        $udvs = $udvsQuery->get();

        $salesByUdv = DB::table('sales')
            ->select(
                'udv_id',
                DB::raw("SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_count"),
                DB::raw("SUM(CASE WHEN status = 'paid' THEN total ELSE 0 END) as paid_total"),
                DB::raw("SUM(CASE WHEN status = 'paid' THEN items ELSE 0 END) as paid_items"),
                DB::raw("SUM(CASE WHEN status = 'paid' THEN cash ELSE 0 END) as cash_received"),
                DB::raw("SUM(CASE WHEN status = 'paid' THEN `change` ELSE 0 END) as change_given"),
                DB::raw("SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count"),
                DB::raw("SUM(CASE WHEN status = 'pending' THEN total ELSE 0 END) as pending_total"),
                DB::raw("SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_count"),
                DB::raw("SUM(CASE WHEN status = 'cancelled' THEN total ELSE 0 END) as cancelled_total")
            )
            ->whereBetween('created_at', [$fromDt, $toDt])
            ->when($udvId && strtolower((string) $udvId) !== 'almacen', fn ($q) => $q->where('udv_id', $udvId))
            ->groupBy('udv_id')
            ->get()
            ->keyBy('udv_id');

        $billsByUdv = DB::table('bills')
            ->select('udv_id', DB::raw('COUNT(*) as bills_count'), DB::raw('SUM(total_expenses) as expenses_total'))
            ->whereBetween('created_at', [$fromDt, $toDt])
            ->groupBy('udv_id')
            ->get()
            ->keyBy(fn ($row) => $row->udv_id === null ? 'almacen' : (string) $row->udv_id);

        $expenseConceptsByUdv = DB::table('expense_details as ed')
            ->join('bills as b', 'b.id', '=', 'ed.bill_id')
            ->select(
                'b.udv_id',
                'ed.concept',
                DB::raw('SUM(ed.amount) as amount')
            )
            ->whereBetween('b.created_at', [$fromDt, $toDt])
            ->groupBy('b.udv_id', 'ed.concept')
            ->get()
            ->groupBy(fn ($row) => $row->udv_id === null ? 'almacen' : (string) $row->udv_id);

        $rows = [];
        $totals = [
            'paid_count' => 0,
            'paid_total' => 0.0,
            'pending_count' => 0,
            'pending_total' => 0.0,
            'cancelled_count' => 0,
            'cancelled_total' => 0.0,
            'expected_cash' => 0.0,
            'expenses_total' => 0.0,
            'net_to_deliver' => 0.0,
        ];

        if (strtolower((string) $udvId) !== 'almacen') {
            foreach ($udvs as $udv) {
                $s = $salesByUdv->get($udv->id);
                $b = $billsByUdv->get((string) $udv->id);
                $paidTotal = (float) ($s->paid_total ?? 0);
                $expensesTotal = (float) ($b->expenses_total ?? 0);
                $cashReceived = (float) ($s->cash_received ?? 0);
                $changeGiven = (float) ($s->change_given ?? 0);
                $expectedCash = max(0, $cashReceived - $changeGiven);
                $net = $paidTotal - $expensesTotal;

                $row = [
                    'udv_id' => $udv->id,
                    'udv_name' => $udv->name,
                    'travel_route' => $udv->travel_route ?? 'N/A',
                    'seller_name' => $udv->seller->name ?? 'Sin asignar',
                    'paid_count' => (int) ($s->paid_count ?? 0),
                    'paid_total' => $paidTotal,
                    'pending_count' => (int) ($s->pending_count ?? 0),
                    'pending_total' => (float) ($s->pending_total ?? 0),
                    'cancelled_count' => (int) ($s->cancelled_count ?? 0),
                    'cancelled_total' => (float) ($s->cancelled_total ?? 0),
                    'expected_cash' => $expectedCash,
                    'expenses_total' => $expensesTotal,
                    'net_to_deliver' => $net,
                    'expense_breakdown' => ($expenseConceptsByUdv->get((string) $udv->id) ?? collect())->map(fn ($e) => [
                        'concept' => $e->concept,
                        'amount' => (float) $e->amount,
                    ])->values()->all(),
                ];

                $rows[] = $row;

                $totals['paid_count'] += $row['paid_count'];
                $totals['paid_total'] += $row['paid_total'];
                $totals['pending_count'] += $row['pending_count'];
                $totals['pending_total'] += $row['pending_total'];
                $totals['cancelled_count'] += $row['cancelled_count'];
                $totals['cancelled_total'] += $row['cancelled_total'];
                $totals['expected_cash'] += $row['expected_cash'];
                $totals['expenses_total'] += $row['expenses_total'];
                $totals['net_to_deliver'] += $row['net_to_deliver'];
            }
        }

        // Gastos de almacén (cuando se ven todos o se selecciona Almacén)
        $warehouseExpenses = 0.0;
        $warehouseBreakdown = [];
        if (!$udvId || strtolower((string) $udvId) === 'almacen') {
            $wb = $billsByUdv->get('almacen');
            $warehouseExpenses = (float) ($wb->expenses_total ?? 0);
            $warehouseBreakdown = ($expenseConceptsByUdv->get('almacen') ?? collect())->map(fn ($e) => [
                'concept' => $e->concept,
                'amount' => (float) $e->amount,
            ])->values()->all();
            $totals['expenses_total'] += $warehouseExpenses;
            $totals['net_to_deliver'] -= $warehouseExpenses;
        }

        return [
            'rows' => $rows,
            'warehouse_expenses' => $warehouseExpenses,
            'warehouse_breakdown' => $warehouseBreakdown,
            'totals' => $totals,
        ];
    }

    /**
     * 2. Utilidad Real y Margen de Ganancia
     */
    public function profit(string $fromDt, string $toDt, $udvId = null): array
    {
        $isAlmacen = strtolower((string) $udvId) === 'almacen';

        $salesTotals = DB::table('sales')
            ->select(
                DB::raw('COUNT(*) as sales_count'),
                DB::raw('COALESCE(SUM(total_before_discounts), 0) as gross_sales'),
                DB::raw('COALESCE(SUM(total), 0) as net_revenue'),
                DB::raw('COALESCE(SUM(discount_for_gift_products + discount_for_purchase_quantity + discount_for_products), 0) as total_discounts')
            )
            ->where('status', 'paid')
            ->whereBetween('created_at', [$fromDt, $toDt])
            ->when($udvId && !$isAlmacen, fn ($q) => $q->where('udv_id', $udvId))
            ->when($isAlmacen, fn ($q) => $q->whereNull('udv_id'))
            ->first();

        $cogsRow = DB::table('sale_details as sd')
            ->join('sales as s', 's.id', '=', 'sd.sale_id')
            ->leftJoin('products as p', 'p.id', '=', 'sd.product_id')
            ->select(
                DB::raw('COALESCE(SUM(sd.quantity * COALESCE(p.net_cost, 0)), 0) as cogs'),
                DB::raw('COALESCE(SUM(sd.quantity), 0) as units_sold')
            )
            ->where('s.status', 'paid')
            ->whereBetween('s.created_at', [$fromDt, $toDt])
            ->when($udvId && !$isAlmacen, fn ($q) => $q->where('s.udv_id', $udvId))
            ->when($isAlmacen, fn ($q) => $q->whereNull('s.udv_id'))
            ->first();

        $expensesTotal = (float) DB::table('bills')
            ->whereBetween('created_at', [$fromDt, $toDt])
            ->when($udvId && !$isAlmacen, fn ($q) => $q->where('udv_id', $udvId))
            ->when($isAlmacen, fn ($q) => $q->whereNull('udv_id'))
            ->sum('total_expenses');

        $lossesCost = (float) DB::table('losses as l')
            ->leftJoin('products as p', 'p.id', '=', 'l.product_id')
            ->whereBetween('l.created_at', [$fromDt, $toDt])
            ->when($udvId && !$isAlmacen, fn ($q) => $q->where('l.udv_id', $udvId))
            ->when($isAlmacen, fn ($q) => $q->whereNull('l.udv_id'))
            ->sum(DB::raw('l.loss * COALESCE(p.net_cost, 0)'));

        $netRevenue = (float) ($salesTotals->net_revenue ?? 0);
        $cogs = (float) ($cogsRow->cogs ?? 0);
        $grossProfit = $netRevenue - $cogs;
        $netProfit = $grossProfit - $expensesTotal - $lossesCost;
        $grossMargin = $netRevenue > 0 ? ($grossProfit / $netRevenue) * 100 : 0;
        $netMargin = $netRevenue > 0 ? ($netProfit / $netRevenue) * 100 : 0;

        // Desglose por categoría
        $byCategory = DB::table('sale_details as sd')
            ->join('sales as s', 's.id', '=', 'sd.sale_id')
            ->join('products as p', 'p.id', '=', 'sd.product_id')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->select(
                DB::raw("COALESCE(c.name, 'Sin categoría') as category_name"),
                DB::raw('SUM(sd.quantity) as units_sold'),
                DB::raw('SUM((sd.price * sd.quantity) - COALESCE(sd.discount, 0)) as revenue'),
                DB::raw('SUM(sd.quantity * COALESCE(p.net_cost, 0)) as cogs')
            )
            ->where('s.status', 'paid')
            ->whereBetween('s.created_at', [$fromDt, $toDt])
            ->when($udvId && !$isAlmacen, fn ($q) => $q->where('s.udv_id', $udvId))
            ->when($isAlmacen, fn ($q) => $q->whereNull('s.udv_id'))
            ->groupBy('c.id', 'c.name')
            ->orderByDesc('revenue')
            ->get()
            ->map(function ($row) {
                $rev = (float) $row->revenue;
                $cost = (float) $row->cogs;
                $profit = $rev - $cost;
                return [
                    'category_name' => $row->category_name,
                    'units_sold' => (int) $row->units_sold,
                    'revenue' => $rev,
                    'cogs' => $cost,
                    'profit' => $profit,
                    'margin' => $rev > 0 ? ($profit / $rev) * 100 : 0,
                ];
            })
            ->all();

        // Desglose por UDV
        $byUdvSales = DB::table('sales as s')
            ->leftJoin('udvs as u', 'u.id', '=', 's.udv_id')
            ->select(
                's.udv_id',
                DB::raw("COALESCE(u.name, 'Almacén / Directa') as udv_name"),
                DB::raw('COUNT(*) as sales_count'),
                DB::raw('SUM(s.total) as revenue')
            )
            ->where('s.status', 'paid')
            ->whereBetween('s.created_at', [$fromDt, $toDt])
            ->when($udvId && !$isAlmacen, fn ($q) => $q->where('s.udv_id', $udvId))
            ->when($isAlmacen, fn ($q) => $q->whereNull('s.udv_id'))
            ->groupBy('s.udv_id', 'u.name')
            ->get();

        $cogsByUdv = DB::table('sale_details as sd')
            ->join('sales as s', 's.id', '=', 'sd.sale_id')
            ->leftJoin('products as p', 'p.id', '=', 'sd.product_id')
            ->select('s.udv_id', DB::raw('SUM(sd.quantity * COALESCE(p.net_cost, 0)) as cogs'))
            ->where('s.status', 'paid')
            ->whereBetween('s.created_at', [$fromDt, $toDt])
            ->groupBy('s.udv_id')
            ->pluck('cogs', 'udv_id');

        $expByUdv = DB::table('bills')
            ->select('udv_id', DB::raw('SUM(total_expenses) as expenses'))
            ->whereBetween('created_at', [$fromDt, $toDt])
            ->groupBy('udv_id')
            ->pluck('expenses', 'udv_id');

        $byUdv = $byUdvSales->map(function ($row) use ($cogsByUdv, $expByUdv) {
            $rev = (float) $row->revenue;
            $cost = (float) ($cogsByUdv[$row->udv_id] ?? 0);
            $exp = (float) ($expByUdv[$row->udv_id] ?? 0);
            $net = $rev - $cost - $exp;
            return [
                'udv_name' => $row->udv_name,
                'sales_count' => (int) $row->sales_count,
                'revenue' => $rev,
                'cogs' => $cost,
                'expenses' => $exp,
                'net_profit' => $net,
                'margin' => $rev > 0 ? ($net / $rev) * 100 : 0,
            ];
        })->sortByDesc('net_profit')->values()->all();

        return [
            'summary' => [
                'sales_count' => (int) ($salesTotals->sales_count ?? 0),
                'units_sold' => (int) ($cogsRow->units_sold ?? 0),
                'gross_sales' => (float) ($salesTotals->gross_sales ?? 0),
                'total_discounts' => (float) ($salesTotals->total_discounts ?? 0),
                'net_revenue' => $netRevenue,
                'cogs' => $cogs,
                'gross_profit' => $grossProfit,
                'gross_margin' => $grossMargin,
                'expenses_total' => $expensesTotal,
                'losses_cost' => $lossesCost,
                'net_profit' => $netProfit,
                'net_margin' => $netMargin,
            ],
            'by_udv' => $byUdv,
            'by_category' => $byCategory,
        ];
    }

    /**
     * 3. Top Productos y Rotación de Inventario
     */
    public function topProducts(string $fromDt, string $toDt, $udvId = null, $categoryId = null, int $lowStockThreshold = 10): array
    {
        $isAlmacen = strtolower((string) $udvId) === 'almacen';

        $topSold = DB::table('sale_details as sd')
            ->join('sales as s', 's.id', '=', 'sd.sale_id')
            ->join('products as p', 'p.id', '=', 'sd.product_id')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->select(
                'p.id',
                'p.name',
                'p.barcode',
                'p.type',
                'p.stock',
                'p.price',
                'p.net_cost',
                DB::raw("COALESCE(c.name, 'Sin categoría') as category_name"),
                DB::raw('SUM(sd.quantity) as units_sold'),
                DB::raw('SUM((sd.price * sd.quantity) - COALESCE(sd.discount, 0)) as revenue'),
                DB::raw('SUM(sd.quantity * COALESCE(p.net_cost, 0)) as cost')
            )
            ->where('s.status', 'paid')
            ->whereBetween('s.created_at', [$fromDt, $toDt])
            ->when($udvId && !$isAlmacen, fn ($q) => $q->where('s.udv_id', $udvId))
            ->when($isAlmacen, fn ($q) => $q->whereNull('s.udv_id'))
            ->when($categoryId, fn ($q) => $q->where('p.category_id', $categoryId))
            ->groupBy('p.id', 'p.name', 'p.barcode', 'p.type', 'p.stock', 'p.price', 'p.net_cost', 'c.name')
            ->orderByDesc('units_sold')
            ->limit(25)
            ->get()
            ->map(function ($row) {
                $rev = (float) $row->revenue;
                $cost = (float) $row->cost;
                return [
                    'id' => $row->id,
                    'name' => $row->name,
                    'barcode' => $row->barcode,
                    'type' => $row->type === 'piece' ? 'Pieza' : 'Paquete',
                    'category_name' => $row->category_name,
                    'stock' => (int) $row->stock,
                    'units_sold' => (int) $row->units_sold,
                    'revenue' => $rev,
                    'profit' => $rev - $cost,
                ];
            })
            ->all();

        $soldProductIds = DB::table('sale_details as sd')
            ->join('sales as s', 's.id', '=', 'sd.sale_id')
            ->where('s.status', 'paid')
            ->whereBetween('s.created_at', [$fromDt, $toDt])
            ->distinct()
            ->pluck('sd.product_id');

        $lowStock = DB::table('products as p')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->select(
                'p.id',
                'p.name',
                'p.barcode',
                'p.type',
                'p.stock',
                'p.price',
                DB::raw("COALESCE(c.name, 'Sin categoría') as category_name")
            )
            ->where('p.stock', '<=', $lowStockThreshold)
            ->when($categoryId, fn ($q) => $q->where('p.category_id', $categoryId))
            ->orderBy('p.stock', 'asc')
            ->limit(25)
            ->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'name' => $row->name,
                'barcode' => $row->barcode,
                'type' => $row->type === 'piece' ? 'Pieza' : 'Paquete',
                'category_name' => $row->category_name,
                'stock' => (int) $row->stock,
                'price' => (float) $row->price,
            ])
            ->all();

        $noMovement = DB::table('products as p')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->select(
                'p.id',
                'p.name',
                'p.barcode',
                'p.stock',
                'p.net_cost',
                'p.price',
                DB::raw("COALESCE(c.name, 'Sin categoría') as category_name")
            )
            ->where('p.stock', '>', 0)
            ->when($soldProductIds->isNotEmpty(), fn ($q) => $q->whereNotIn('p.id', $soldProductIds))
            ->when($categoryId, fn ($q) => $q->where('p.category_id', $categoryId))
            ->orderByDesc('p.stock')
            ->limit(25)
            ->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'name' => $row->name,
                'barcode' => $row->barcode,
                'category_name' => $row->category_name,
                'stock' => (int) $row->stock,
                'inventory_value' => (int) $row->stock * (float) $row->net_cost,
            ])
            ->all();

        $totalLowStockCount = Product::where('stock', '<=', $lowStockThreshold)
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->count();

        $totalNoMovementCount = Product::where('stock', '>', 0)
            ->when($soldProductIds->isNotEmpty(), fn ($q) => $q->whereNotIn('id', $soldProductIds))
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->count();

        return [
            'summary' => [
                'distinct_sold' => $soldProductIds->count(),
                'low_stock_count' => $totalLowStockCount,
                'no_movement_count' => $totalNoMovementCount,
                'top_revenue' => collect($topSold)->sum('revenue'),
            ],
            'top_sold' => $topSold,
            'low_stock' => $lowStock,
            'no_movement' => $noMovement,
        ];
    }

    /**
     * 4. Auditoría de Descuentos, Regalos y Promociones
     */
    public function discounts(string $fromDt, string $toDt, $udvId = null): array
    {
        $isAlmacen = strtolower((string) $udvId) === 'almacen';

        $baseQuery = DB::table('sales as s')
            ->where('s.status', 'paid')
            ->whereBetween('s.created_at', [$fromDt, $toDt])
            ->when($udvId && !$isAlmacen, fn ($q) => $q->where('s.udv_id', $udvId))
            ->when($isAlmacen, fn ($q) => $q->whereNull('s.udv_id'));

        $agg = (clone $baseQuery)->select(
            DB::raw('COALESCE(SUM(s.total_before_discounts), 0) as gross_sales'),
            DB::raw('COALESCE(SUM(s.discount_for_gift_products), 0) as disc_gift'),
            DB::raw('COALESCE(SUM(s.discount_for_purchase_quantity), 0) as disc_purchase'),
            DB::raw('COALESCE(SUM(s.discount_for_products), 0) as disc_products'),
            DB::raw('COALESCE(SUM(s.gift_products), 0) as gift_items'),
            DB::raw('SUM(CASE WHEN (s.discount_for_gift_products + s.discount_for_purchase_quantity + s.discount_for_products) > 0 OR s.gift_products > 0 THEN 1 ELSE 0 END) as discounted_sales_count')
        )->first();

        $totalDiscounts = (float) ($agg->disc_gift ?? 0) + (float) ($agg->disc_purchase ?? 0) + (float) ($agg->disc_products ?? 0);
        $grossSales = (float) ($agg->gross_sales ?? 0);

        $bySeller = (clone $baseQuery)
            ->leftJoin('users as u', 'u.id', '=', 's.seller_id')
            ->leftJoin('udvs as udv', 'udv.id', '=', 's.udv_id')
            ->select(
                DB::raw("COALESCE(u.name, 'Sin vendedor') as seller_name"),
                DB::raw("COALESCE(udv.name, 'Almacén / Directa') as udv_name"),
                DB::raw('COUNT(*) as sales_count'),
                DB::raw('COALESCE(SUM(s.total_before_discounts), 0) as gross_sales'),
                DB::raw('COALESCE(SUM(s.discount_for_gift_products), 0) as disc_gift'),
                DB::raw('COALESCE(SUM(s.discount_for_purchase_quantity), 0) as disc_purchase'),
                DB::raw('COALESCE(SUM(s.discount_for_products), 0) as disc_products'),
                DB::raw('COALESCE(SUM(s.gift_products), 0) as gift_items')
            )
            ->groupBy('s.seller_id', 'u.name', 's.udv_id', 'udv.name')
            ->get()
            ->map(function ($row) {
                $totalDisc = (float) $row->disc_gift + (float) $row->disc_purchase + (float) $row->disc_products;
                $gross = (float) $row->gross_sales;
                return [
                    'seller_name' => $row->seller_name,
                    'udv_name' => $row->udv_name,
                    'sales_count' => (int) $row->sales_count,
                    'gross_sales' => $gross,
                    'disc_gift' => (float) $row->disc_gift,
                    'disc_purchase' => (float) $row->disc_purchase,
                    'disc_products' => (float) $row->disc_products,
                    'total_discounts' => $totalDisc,
                    'gift_items' => (int) $row->gift_items,
                    'discount_pct' => $gross > 0 ? ($totalDisc / $gross) * 100 : 0,
                ];
            })
            ->sortByDesc('total_discounts')
            ->values()
            ->all();

        $details = Sale::with(['seller', 'client', 'udv'])
            ->where('status', 'paid')
            ->whereBetween('created_at', [$fromDt, $toDt])
            ->when($udvId && !$isAlmacen, fn ($q) => $q->where('udv_id', $udvId))
            ->when($isAlmacen, fn ($q) => $q->whereNull('udv_id'))
            ->where(function ($q) {
                $q->where('discount_for_gift_products', '>', 0)
                    ->orWhere('discount_for_purchase_quantity', '>', 0)
                    ->orWhere('discount_for_products', '>', 0)
                    ->orWhere('gift_products', '>', 0);
            })
            ->latest('created_at')
            ->limit(50)
            ->get();

        return [
            'summary' => [
                'gross_sales' => $grossSales,
                'disc_gift' => (float) ($agg->disc_gift ?? 0),
                'disc_purchase' => (float) ($agg->disc_purchase ?? 0),
                'disc_products' => (float) ($agg->disc_products ?? 0),
                'total_discounts' => $totalDiscounts,
                'gift_items' => (int) ($agg->gift_items ?? 0),
                'discounted_sales_count' => (int) ($agg->discounted_sales_count ?? 0),
                'discount_pct' => $grossSales > 0 ? ($totalDiscounts / $grossSales) * 100 : 0,
            ],
            'by_seller' => $bySeller,
            'details' => $details,
        ];
    }

    /**
     * 5. Reporte Consolidado de Mermas
     */
    public function losses(string $fromDt, string $toDt, $udvId = null): array
    {
        $isAlmacen = strtolower((string) $udvId) === 'almacen';

        $items = Loss::with(['product', 'udv'])
            ->whereBetween('created_at', [$fromDt, $toDt])
            ->when($udvId && !$isAlmacen, fn ($q) => $q->where('udv_id', $udvId))
            ->when($isAlmacen, fn ($q) => $q->whereNull('udv_id'))
            ->latest('created_at')
            ->get();

        $rows = $items->map(function ($loss) {
            $unitCost = (float) ($loss->product->net_cost ?? 0);
            $costLost = $loss->loss * $unitCost;
            return [
                'id' => $loss->id,
                'date' => $loss->created_at,
                'product_name' => $loss->product->name ?? 'Producto eliminado',
                'location' => $loss->udv ? 'UDV ' . $loss->udv->name : 'Almacén',
                'is_warehouse' => $loss->udv_id === null,
                'units' => (int) $loss->loss,
                'unit_cost' => $unitCost,
                'cost_lost' => $costLost,
                'concept' => $loss->concept,
            ];
        });

        $byLocation = $rows->groupBy('location')->map(function ($group, $loc) {
            return [
                'location' => $loc,
                'events' => $group->count(),
                'units' => $group->sum('units'),
                'cost_lost' => $group->sum('cost_lost'),
            ];
        })->sortByDesc('cost_lost')->values()->all();

        return [
            'summary' => [
                'events' => $rows->count(),
                'total_units' => $rows->sum('units'),
                'total_cost_lost' => $rows->sum('cost_lost'),
                'warehouse_cost' => $rows->where('is_warehouse', true)->sum('cost_lost'),
                'udv_cost' => $rows->where('is_warehouse', false)->sum('cost_lost'),
            ],
            'by_location' => $byLocation,
            'rows' => $rows->all(),
        ];
    }

    /**
     * 6. Cartera de Clientes (Activos vs Inactivos)
     */
    public function clients(string $fromDt, string $toDt, $udvId = null, int $inactiveDays = 30): array
    {
        $isAlmacen = strtolower((string) $udvId) === 'almacen';

        $activeClients = DB::table('sales as s')
            ->join('users as u', 'u.id', '=', 's.client_id')
            ->select(
                'u.id',
                'u.name',
                'u.business',
                'u.phone',
                'u.address',
                DB::raw('COUNT(*) as purchases_count'),
                DB::raw('SUM(s.total) as total_spent'),
                DB::raw('AVG(s.total) as avg_ticket'),
                DB::raw('MAX(s.created_at) as last_purchase')
            )
            ->where('s.status', 'paid')
            ->whereNotNull('s.client_id')
            ->whereBetween('s.created_at', [$fromDt, $toDt])
            ->when($udvId && !$isAlmacen, fn ($q) => $q->where('s.udv_id', $udvId))
            ->when($isAlmacen, fn ($q) => $q->whereNull('s.udv_id'))
            ->groupBy('u.id', 'u.name', 'u.business', 'u.phone', 'u.address')
            ->orderByDesc('total_spent')
            ->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'name' => $row->name,
                'business' => $row->business ?? 'N/A',
                'phone' => $row->phone ?? 'N/A',
                'purchases_count' => (int) $row->purchases_count,
                'total_spent' => (float) $row->total_spent,
                'avg_ticket' => (float) $row->avg_ticket,
                'last_purchase' => $row->last_purchase,
            ])
            ->all();

        $cutoff = Carbon::now()->subDays($inactiveDays)->startOfDay();

        $lastSalesByClient = DB::table('sales')
            ->select('client_id', DB::raw('MAX(created_at) as last_purchase'), DB::raw('COUNT(*) as lifetime_purchases'))
            ->where('status', 'paid')
            ->whereNotNull('client_id')
            ->groupBy('client_id')
            ->get()
            ->keyBy('client_id');

        $allClients = User::whereHas('roles', fn ($q) => $q->where('name', 'Client'))
            ->select('id', 'name', 'business', 'phone', 'address')
            ->orderBy('name')
            ->get();

        $inactiveClients = $allClients->filter(function ($client) use ($lastSalesByClient, $cutoff) {
            $last = $lastSalesByClient->get($client->id);
            if (!$last || !$last->last_purchase) {
                return true;
            }
            return Carbon::parse($last->last_purchase)->lt($cutoff);
        })->map(function ($client) use ($lastSalesByClient) {
            $last = $lastSalesByClient->get($client->id);
            $lastDate = $last && $last->last_purchase ? Carbon::parse($last->last_purchase) : null;
            return [
                'id' => $client->id,
                'name' => $client->name,
                'business' => $client->business ?? 'N/A',
                'phone' => $client->phone ?? 'N/A',
                'address' => $client->address ?? 'N/A',
                'lifetime_purchases' => (int) ($last->lifetime_purchases ?? 0),
                'last_purchase' => $lastDate ? $lastDate->format('Y-m-d') : null,
                'days_inactive' => $lastDate ? $lastDate->diffInDays(Carbon::now()) : null,
            ];
        })->sortByDesc('lifetime_purchases')->values()->all();

        $totalSpentActive = collect($activeClients)->sum('total_spent');
        $totalPurchasesActive = collect($activeClients)->sum('purchases_count');

        return [
            'summary' => [
                'total_clients' => $allClients->count(),
                'active_count' => count($activeClients),
                'inactive_count' => count($inactiveClients),
                'active_revenue' => $totalSpentActive,
                'avg_ticket' => $totalPurchasesActive > 0 ? $totalSpentActive / $totalPurchasesActive : 0,
            ],
            'active_clients' => $activeClients,
            'inactive_clients' => $inactiveClients,
        ];
    }

    /**
     * 7. Gastos Agrupados por Concepto
     */
    public function expensesByConcept(string $fromDt, string $toDt, $udvId = null): array
    {
        $isAlmacen = strtolower((string) $udvId) === 'almacen';

        $baseQuery = DB::table('expense_details as ed')
            ->join('bills as b', 'b.id', '=', 'ed.bill_id')
            ->leftJoin('udvs as u', 'u.id', '=', 'b.udv_id')
            ->whereBetween('b.created_at', [$fromDt, $toDt])
            ->when($udvId && !$isAlmacen, fn ($q) => $q->where('b.udv_id', $udvId))
            ->when($isAlmacen, fn ($q) => $q->whereNull('b.udv_id'));

        $byConceptRaw = (clone $baseQuery)
            ->select(
                'ed.concept',
                DB::raw('COUNT(*) as items_count'),
                DB::raw('SUM(ed.amount) as total_amount')
            )
            ->groupBy('ed.concept')
            ->orderByDesc('total_amount')
            ->get();

        $grandTotal = (float) $byConceptRaw->sum('total_amount');

        $byConcept = $byConceptRaw->map(fn ($row) => [
            'concept' => $row->concept,
            'items_count' => (int) $row->items_count,
            'total_amount' => (float) $row->total_amount,
            'pct' => $grandTotal > 0 ? ((float) $row->total_amount / $grandTotal) * 100 : 0,
        ])->all();

        $byLocation = (clone $baseQuery)
            ->select(
                DB::raw("COALESCE(u.name, 'Almacén') as location"),
                DB::raw('COUNT(DISTINCT b.id) as bills_count'),
                DB::raw('COUNT(*) as items_count'),
                DB::raw('SUM(ed.amount) as total_amount')
            )
            ->groupBy('b.udv_id', 'u.name')
            ->orderByDesc('total_amount')
            ->get()
            ->map(fn ($row) => [
                'location' => $row->location,
                'bills_count' => (int) $row->bills_count,
                'items_count' => (int) $row->items_count,
                'total_amount' => (float) $row->total_amount,
                'pct' => $grandTotal > 0 ? ((float) $row->total_amount / $grandTotal) * 100 : 0,
            ])->all();

        $details = (clone $baseQuery)
            ->select(
                'b.id as bill_id',
                'b.created_at',
                DB::raw("COALESCE(u.name, 'Almacén') as location"),
                'ed.concept',
                'ed.description',
                'ed.amount'
            )
            ->orderByDesc('b.created_at')
            ->limit(100)
            ->get()
            ->map(fn ($row) => [
                'bill_id' => $row->bill_id,
                'date' => $row->created_at,
                'location' => $row->location,
                'concept' => $row->concept,
                'description' => $row->description,
                'amount' => (float) $row->amount,
            ])->all();

        return [
            'summary' => [
                'total_amount' => $grandTotal,
                'concepts_count' => count($byConcept),
                'items_count' => (int) $byConceptRaw->sum('items_count'),
                'top_concept' => $byConcept[0]['concept'] ?? 'N/A',
            ],
            'by_concept' => $byConcept,
            'by_location' => $byLocation,
            'details' => $details,
        ];
    }
}
