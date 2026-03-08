<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\BaseController as BaseController;
use App\Http\Resources\SaleResource;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\Udv;
use App\Models\UdvProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;
use Validator;

class ApiSaleController extends BaseController
{
    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'sale_code' => 'required',
            'total' => 'required',
            'items' => 'required',
            'cash' => 'required',
            'change' => 'required',
            'client_id' => '',
            'seller_id' => 'required',
            'udv_id' => 'required',
            'products' => 'required',
        ]);

        $products = $request->products;

        if($validator->fails()){
            return $this->sendError('Validation Error.', $validator->errors());
        }

        DB::beginTransaction();

        try {
            $sale = Sale::create([
                'sale_code' => $request->sale_code,
                'total_before_discounts' => $request->total_before_discounts,
                'total' => $request->total,
                'items' => $request->items,
                'cash' => $request->cash,
                'change' => $request->change,
                'give_away' => $request->give_away,
                'discount_for_gift_products' => $request->discount_for_gift_products,
                'discount_for_purchase_quantity' => $request->discount_for_purchase_quantity,
                'discount_for_products' => $request->discount_for_products,
                'gift_products' => $request->gift_products,
                'client_id' => $request->client_id,
                'seller_id' => $request->seller_id,
                'udv_id' => $request->udv_id,
                'date' => \Carbon\Carbon::parse($request->date)->format('Y-m-d H:i:s'),
                'status' => $request->status, // paid, pending, cancelled
            ]);

            if($sale) {
                foreach($products as $item) {
                    SaleDetail::create([
                        'price' => $item['price'],
                        'quantity' => $item['quantity'],
                        'product_id' => $item['product_id'],
                        'sale_id' => $sale->id,
                        'discount' => $item['discount']
                    ]);
                }
            }


            DB::commit();
        } catch (Throwable $th) {
            DB::rollBack();
            activity()->withProperties([
                'key' => "Error al guardar la venta",
                'component' => 'app\Http\Controllers\Api\ApiSaleController.php',
                'function' => "store",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al guardar la venta");
            return $this->sendError('Validation Error.', $th->getMessage(). ' - Linea ' .$th->getLine());
        }



        return $this->sendResponse(new SaleResource($sale), 'Sale created successfully.');
    }


    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request)
    {
        //
    }

}
