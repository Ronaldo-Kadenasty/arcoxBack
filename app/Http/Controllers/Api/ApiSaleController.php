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
                'total' => $request->total,
                'items' => $request->items,
                'cash' => $request->cash,
                'change' => $request->change,
                'client_id' => $request->client_id,
                'seller_id' => $request->seller_id,
                'udv_id' => $request->udv_id,
            ]);

            if($sale) {
                foreach($products as $item) {
                    SaleDetail::create([
                        'price' => $item['price'],
                        'quantity' => $item['quantity'],
                        'product_id' => $item['id'],
                        'sale_id' => $sale->id,
                    ]);

                    $udv = Udv::where('seller_id', $sale->seller_id)->first();
                    $udvProduct = UdvProduct::where('udv_id', $udv->id)->where('id', $item['id'])->first();
                    // if($udvProduct->type == 'Paquete') {
                    //     $total_package = $udvProduct->total_package - $item['quantity']; 
                    //     $stock = $udvProduct->stock - ($item['quantity'] * $udvProduct->pieces_per_package);

                    //     $udvProduct->total_package = $total_package; 
                    //     $udvProduct->stock = $stock;   
                        
                    //     $udvProduct->piece->total_package = $total_package;
                    //     $udvProduct->piece->stock = $stock;
                    //     $udvProduct->piece->save();
                    // } else {
                    //     if($udvProduct->package) {
                    //         $stock = $udvProduct->stock - $item['quantity'];
                    //         $package = floor($stock / $udvProduct->package->pieces_per_package);

                    //         $udvProduct->total_package = $package; 
                    //         $udvProduct->stock = $stock;

                    //         $udvProduct->package->total_package = $package;
                    //         $udvProduct->package->stock = $stock;
                    //         $udvProduct->package->save();
                    //     } else {
                    //         $stock = $udvProduct->stock - $item['quantity'];
                    //         $udvProduct->stock = $stock;
                    //     }
                        
                    // }
                    $udvProduct->stock = $udvProduct->stock - $item['quantity'];

                    $udvProduct->save();                   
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
    public function update(Request $request, Product $product)
    {
        // $input = $request->all();
   
        // $validator = Validator::make($input, [
        //     'name' => 'required',
        //     'detail' => 'required'
        // ]);
   
        // if($validator->fails()){
        //     return $this->sendError('Validation Error.', $validator->errors());       
        // }
   
        // $product->name = $input['name'];
        // $product->detail = $input['detail'];
        // $product->save();
   
        // return $this->sendResponse(new ProductResource($product), 'Product updated successfully.');
    }

}
