<?php

use App\Http\Controllers\Api\ApiCategoriesController;
use App\Http\Controllers\Api\ApiProductsController;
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
    Route::get('products', [ApiProductsController::class, 'index']); //Todos los productos
    Route::get('products/{id}', [ApiProductsController::class, 'show']); //Producto especifico
    Route::get('udvs', [ApiUdvsController::class, 'index']); //Todos las udvs
    Route::get('udvs/{id}', [ApiUdvsController::class, 'show']); //Udv especifica
    Route::get('sellers', [ApiUsersController::class, 'index']); //Todos los vendedores
    Route::get('sellers/{id}', [ApiUsersController::class, 'show']); //Vendedor especifico
    Route::get('categories', [ApiCategoriesController::class, 'index']); //Todos las categorias
    Route::get('categories/{id}', [ApiCategoriesController::class, 'show']); //Categoria especifica
    Route::post('sale', [ApiSaleController::class, 'store']); //TVenta de productos UDV

    // Route::controller(ApiCategoriesController::class)->group(function(){
    //     Route::get('categories', 'index');
    //     Route::get('categories/{id}', 'show');
    // });
});
