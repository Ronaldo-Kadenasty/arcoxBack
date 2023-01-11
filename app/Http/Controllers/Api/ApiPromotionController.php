<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\BaseController as BaseController;
use App\Http\Resources\GiftProductResource;
use App\Http\Resources\PromotionResource;
use App\Http\Resources\TypePromotionResource;
use App\Models\Promotion;
use App\Models\PromotionDetail;
use App\Models\PromotionProduct;
use Illuminate\Http\Request;
use Throwable;

class ApiPromotionController extends BaseController
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $promotions = PromotionResource::collection(PromotionDetail::with(['product', 'promotionProducts', 'promotion'])->where('status', true)->get());
        return $this->sendResponse($promotions, 'Promotions retrieved successfully.');
    }

    public function giftProducts() {
        $gift_products = GiftProductResource::collection(PromotionProduct::with(['product'])->latest('id')->get());
        return $this->sendResponse($gift_products, 'Gifts products retrieved successfully.');
    }

    public function promotion($id) {
        $promotion = Promotion::where('id',$id)->first();

        if (is_null($promotion)) {
            return $this->sendError('Promotion not found.');
        }
        
        $p = (new TypePromotionResource($promotion->loadMissing()))->response();
   
        return $this->sendResponse($p, 'Promotion retrieved successfully.');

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
        $promotion = PromotionDetail::where('id',$id)->first();

        if (is_null($promotion)) {
            return $this->sendError('Promotion not found.');
        }
        
        $p = (new PromotionResource($promotion->loadMissing(['product', 'promotionProducts', 'promotion'])))->response();
   
        return $this->sendResponse($p, 'Promotion retrieved successfully.');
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
        //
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
