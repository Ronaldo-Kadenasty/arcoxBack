<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\UdvProduct;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AuditUdvDuplicates extends Command
{
    protected $signature = 'arcox:audit-udv-duplicates {--fix : Consolida filas duplicadas sumando stock y conservando el barcode actual del catálogo}';

    protected $description = 'Detecta y opcionalmente consolida filas duplicadas en udv_products por (udv_id, old_product_id).';

    public function handle(): int
    {
        $duplicates = DB::table('udv_products')
            ->select('udv_id', 'old_product_id', DB::raw('COUNT(*) as total'))
            ->groupBy('udv_id', 'old_product_id')
            ->having('total', '>', 1)
            ->get();

        if ($duplicates->isEmpty()) {
            $this->info('No se encontraron productos duplicados en udv_products.');
            return Command::SUCCESS;
        }

        $this->warn("Se encontraron {$duplicates->count()} grupos duplicados en udv_products:");

        foreach ($duplicates as $dup) {
            $rows = UdvProduct::where('udv_id', $dup->udv_id)
                ->where('old_product_id', $dup->old_product_id)
                ->orderBy('id')
                ->get();

            $product = Product::find($dup->old_product_id);
            $summary = $rows->map(fn ($r) => "id:{$r->id} bc:{$r->barcode} stk:{$r->stock}")->implode(' | ');
            $this->line(" - UDV #{$dup->udv_id}, product #{$dup->old_product_id} (" . ($product->name ?? 'eliminado') . "): {$summary}");

            if ($this->option('fix')) {
                DB::transaction(function () use ($rows, $product) {
                    $keeper = $product
                        ? ($rows->firstWhere('barcode', $product->barcode) ?? $rows->last())
                        : $rows->last();

                    $keeper->stock = (int) $rows->sum('stock');
                    $keeper->total_pieces = (int) $rows->sum('total_pieces');
                    if ($product) {
                        $keeper->barcode = $product->barcode;
                        $keeper->name = $product->name;
                        $keeper->slug = $product->slug;
                        $keeper->price = $product->price;
                        $keeper->image = $product->image;
                    }
                    $keeper->save();

                    $toDelete = $rows->where('id', '!=', $keeper->id)->pluck('id');
                    UdvProduct::whereIn('id', $toDelete)->delete();
                });
            }
        }

        if ($this->option('fix')) {
            $this->info('Duplicados consolidados correctamente.');
        } else {
            $this->comment('Ejecuta con --fix para consolidar los duplicados.');
        }

        return Command::SUCCESS;
    }
}
