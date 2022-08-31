<?php

use App\Http\Controllers\ExportController;
use App\Http\Controllers\QRController;
use App\Http\Livewire\Categories\AddCategory;
use App\Http\Livewire\Categories\Categories;
use App\Http\Livewire\Categories\EditCategory;
use App\Http\Livewire\Dashboard\Dashboard;
use App\Http\Livewire\Denominations\Denominations;
use App\Http\Livewire\Losses\Losses;
use App\Http\Livewire\Products\AddProduct;
use App\Http\Livewire\Products\EditProduct;
use App\Http\Livewire\Products\Products;
use App\Http\Livewire\Providers\Providers;
use App\Http\Livewire\Sales\Sales;
use App\Http\Livewire\Sales\SalesReports;
use App\Http\Livewire\Settings\Settings;
use App\Http\Livewire\Udvs\AddUdv;
use App\Http\Livewire\Udvs\CargoDetails;
use App\Http\Livewire\Udvs\EditUdv;
use App\Http\Livewire\Udvs\UdvProducts;
use App\Http\Livewire\Udvs\Udvs;
use App\Http\Livewire\Users\AddUser;
use App\Http\Livewire\Users\EditUser;
use App\Http\Livewire\Users\Menu as MenuUsers;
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
    return redirect('/login');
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

    /** RUTAS PARA MOSTRAR, AGREGAR Y EDITAR USUARIOS DEL SISTEMA (CLIENTES, VENDEDORES, ETC.) */
    Route::get('/users', MenuUsers::class)->name('menu-users');
    Route::get('/users/{role}', Users::class)->name('users');
    Route::get('/add-user/{role}', AddUser::class)->name('add-user');
    Route::get('/edit-user/{role}/{user_id}', EditUser::class)->name('edit-user');
    /** RUTAS PARA MOSTRAR, AGREGAR Y EDITAR PRODUCTOS */
    Route::get('/products', Products::class)->name('products');
    Route::get('/add-product', AddProduct::class)->name('add-product');
    Route::get('/edit-product/{product_id}', EditProduct::class)->name('edit-product');
    /** RUTAS PARA GENERAR VENTAS DE PRODUCTOS Y CONSULTAS DE CORTE DE CAJA */
    Route::get('/sales', Sales::class)->name('sales');
    Route::get('/sales-reports', SalesReports::class)->name('sales-reports');
    /** RUTAS PARA MOSTRAR, AGREGAR Y EDITAR CATEGORIAS */
    Route::get('/categories', Categories::class)->name('categories');
    Route::get('/add-category', AddCategory::class)->name('add-category');
    Route::get('/edit-category/{category_id}', EditCategory::class)->name('edit-category');
    /** RUTAS PARA MOSTRAR, AGREGAR Y EDITAR DENOMINACIONES */
    Route::get('/denominations', Denominations::class)->name('denominations');
    /** RUTAS PARA MOSTRAR, AGREGAR Y EDITAR UNIDADES DE VENTA MOVILES */
    Route::get('/udvs', Udvs::class)->name('udvs');
    Route::get('/add-udv', AddUdv::class)->name('add-udv');
    Route::get('/edit-udv/{udv_id}', EditUdv::class)->name('edit-udv');
    Route::get('/udv-products/{udv_id}', UdvProducts::class)->name('udv-products');
    Route::get('/cargo-details/{udv_id}', CargoDetails::class)->name('cargo-details');
    /** RUTAS PARA CONFIGURACIONES EXTRAS DEL SISTEMA */
    Route::get('/settings', Settings::class)->name('settings');
    /** RUTAS PARA DATOS DE PROVEEDORES */
    Route::get('/providers', Providers::class)->name('providers');
    /** RUTAS PARA DATOS DE PROVEEDORES */
    Route::get('/losses/{product_id}', Losses::class)->name('losses');


    /** GENERACION DE QRS DE CLIENTE */
    Route::get('qrcode/{user_id}', [QRController::class, 'generateQrCode'])->name('generateQr');
    /** GENERACION DE REPORTES DE VENTAS EN PDF */
    Route::get('sales-report-by-date-pdf/{reportType}/{from}/{to}', [ExportController::class, 'exportPDF'])->name('sales-report-by-date-pdf');
    Route::get('daily-sales-report-pdf/{reportType}', [ExportController::class, 'exportPDF'])->name('daily-sales-report-pdf');
    /** GENERACION DE REPORTES DE VENTAS EN EXCEL */
    Route::get('sales-report-by-date-excel/{reportType}/{from}/{to}', [ExportController::class, 'exportEXCEL'])->name('sales-report-by-date-excel');
    Route::get('daily-sales-report-excel/{reportType}', [ExportController::class, 'exportEXCEL'])->name('daily-sales-report-excel');
});

