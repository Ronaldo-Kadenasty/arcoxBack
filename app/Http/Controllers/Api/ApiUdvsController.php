<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\BaseController as BaseController;
use App\Http\Resources\UdvResource;
use App\Models\Udv;
use App\Models\UdvProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;
use Validator;

class ApiUdvsController extends BaseController
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $udvs = UdvResource::collection(Udv::with(['products', 'seller'])->latest('id')->get());
        return $this->sendResponse($udvs, 'Udvs retrieved successfully.');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $udv = Udv::where('id',$id)->first();

        if (is_null($udv)) {
            return $this->sendError('Udv not found.');
        }

        $u = new UdvResource($udv);
    
        return $this->sendResponse($u, 'Udv retrieved successfully.');
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required',
            'products' => 'required'
        ]);

        $udv = Udv::where('id',$id)->first();
        if (is_null($udv)) {
            return $this->sendError('Udv not found.');
        }

        $products = $request->products;
   
        if($validator->fails()){
            return $this->sendError('Validation Error.', $validator->errors());       
        }
   
        DB::beginTransaction();

        try {

            foreach($products as $item) {
                if (!isset($item['id'])) {
                    continue;
                }
                $udvProduct = UdvProduct::where('id', $item['id'])->where('udv_id', $udv->id)->first();
                if (!$udvProduct) {
                    continue;
                }
                if (isset($item['stock'])) {
                    $udvProduct->stock = $item['stock'];
                }
                if (isset($item['total_pieces'])) {
                    $udvProduct->total_pieces = $item['total_pieces'];
                }
                $udvProduct->update();
            } 
            DB::commit();
        } catch (Throwable $th) {
            DB::rollBack();
            activity()->withProperties([
                'key' => "Error al actualizar la udv",
                'component' => 'app\Http\Controllers\Api\ApiUdvsController.php',
                'function' => "update",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al actualizar la udv");  
            return $this->sendError('Validation Error.', $th->getMessage(). ' - Linea ' .$th->getLine());  
        }
        
        return $this->sendResponse(new UdvResource($udv), 'Udv Products updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }
}
