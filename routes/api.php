<?php

use App\Http\Controllers\Api\ApiProductsController;
use App\Http\Controllers\Api\ApiUdvsController;
use App\Http\Controllers\Api\ApiUsersController;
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

Route::get('products', [ApiProductsController::class, 'index']); //Todos los productos
Route::get('products/{id}', [ApiProductsController::class, 'show']); //Producto especifico
Route::get('udvs', [ApiUdvsController::class, 'index']); //Todos las udvs
Route::get('udvs/{id}', [ApiUdvsController::class, 'show']); //Udv especifica
Route::get('sellers', [ApiUsersController::class, 'index']); //Todos los vendedores
Route::get('sellers/{id}', [ApiUsersController::class, 'show']); //Vendedor especifico

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});
