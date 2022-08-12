<?php

use App\Http\Controllers\QRController;
use App\Http\Livewire\Categories\Categories;
use App\Http\Livewire\Dashboard\Dashboard;
use App\Http\Livewire\Products\AddProduct;
use App\Http\Livewire\Products\EditProduct;
use App\Http\Livewire\Products\Products;
use App\Http\Livewire\Users\AddUser;
use App\Http\Livewire\Users\EditUser;
use App\Http\Livewire\Users\Users;  
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified'
])->group(function () {
    // Route::get('/dashboard', function () {
    //     return view('dashboard');
    // })->name('dashboard');
    Route::get('/dashboard', Dashboard::class)->name('dashboard');

    Route::get('/users/{role}', Users::class)->name('users');
    Route::get('/add-user/{role}', AddUser::class)->name('add-user');
    Route::get('/edit-user/{role}/{user_id}', EditUser::class)->name('edit-user');

    Route::get('/products', Products::class)->name('products');
    Route::get('/add-product', AddProduct::class)->name('add-product');
    Route::get('/edit-product/{product_id}', EditProduct::class)->name('edit-product');
    Route::get('/categories', Categories::class)->name('categories');
});

Route::get('qrcode/{user_id}', [QRController::class, 'generateQrCode'])->name('generateQr');