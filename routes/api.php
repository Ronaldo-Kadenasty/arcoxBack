<?php

use App\Http\Controllers\Api\ApiBillsController;
use App\Http\Controllers\Api\ApiCategoriesController;
use App\Http\Controllers\Api\ApiProductsController;
use App\Http\Controllers\Api\ApiPromotionController;
use App\Http\Controllers\Api\ApiSaleController;
use App\Http\Controllers\Api\ApiUdvsController;
use App\Http\Controllers\Api\ApiUsersController;
use App\Http\Controllers\Api\RegisterController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::controller(RegisterController::class)->group(function(){
    Route::post('register', 'register');
    Route::post('login', 'login');
});



Route::middleware('auth:sanctum')->group( function () {

    Route::controller(ApiProductsController::class)->group(function(){
        Route::get('products', 'index'); 
        Route::get('products/{id}', 'show'); 
    });

    Route::controller(ApiUsersController::class)->group(function(){
        Route::get('sellers', 'index'); 
        Route::get('clients', 'getClients'); 
        Route::get('sellers/{id}', 'show'); 
    });

    Route::controller(ApiCategoriesController::class)->group(function(){
        Route::get('categories', 'index'); 
        Route::get('categories/{id}', 'show'); 
    });

    Route::controller(ApiUdvsController::class)->group(function(){
        Route::get('udvs', 'index'); 
        Route::get('udvs/{id}', 'show'); 
        Route::put('udvs/update/{id}', 'update');
    });

    Route::controller(ApiSaleController::class)->group(function(){
        Route::post('sale', 'store'); 
    });

    Route::controller(ApiPromotionController::class)->group(function(){
        Route::get('promotions', 'index'); 
        Route::get('promotions/{id}', 'show'); 
    });

    Route::controller(ApiBillsController::class)->group(function(){
        Route::post('bills', 'store');
    });

});
