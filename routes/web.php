<?php

use App\Http\Controllers\AdvancedReportExportController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\PrinterController;
use App\Http\Controllers\QRController;
use App\Http\Livewire\Bills\AddBill;
use App\Http\Livewire\Bills\Bills;
use App\Http\Livewire\Bills\EditBill;
use App\Http\Livewire\Categories\AddCategory;
use App\Http\Livewire\Categories\Categories;
use App\Http\Livewire\Categories\EditCategory;
use App\Http\Livewire\Dashboard\Dashboard;
use App\Http\Livewire\Denominations\Denominations;
use App\Http\Livewire\Losses\Losses;
use App\Http\Livewire\Products\AddProduct;
use App\Http\Livewire\Products\EditProduct;
use App\Http\Livewire\Products\LoadProductInventory;
use App\Http\Livewire\Products\Products;
use App\Http\Livewire\Promotions\AddPromotion;
use App\Http\Livewire\Promotions\EditPromotion;
use App\Http\Livewire\Promotions\Promotions;
use App\Http\Livewire\Providers\AddProvider;
use App\Http\Livewire\Providers\EditProvider;
use App\Http\Livewire\Providers\Providers;
use App\Http\Livewire\Reports\AdvancedReports;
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
use App\Models\Product;
use App\Models\Setting;
use App\Models\UdvProduct;
use Illuminate\Support\Facades\Artisan;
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

Route::get('/optimize', function () {
    Artisan::call('optimize:clear');
    echo 'Cache eliminado';
})->name('cache');

Route::middleware([
    'auth:sanctum',
    'permission.login',
    config('jetstream.auth_session'),
    'verified'
])->group(function () {
    // Route::get('/dashboard', function () {
    //     return view('dashboard');
    // })->name('dashboard');
    Route::get('/dashboard', Dashboard::class)->name('dashboard');

    /** RUTAS PARA MOSTRAR, AGREGAR Y EDITAR USUARIOS DEL SISTEMA (CLIENTES, VENDEDORES, ETC.) */
    Route::get('/users', MenuUsers::class)->name('menu-users')->middleware('can:Menu usuarios');
    Route::get('/users/{role}', Users::class)->name('users')->middleware('can:Menu usuarios');
    Route::get('/add-user/{role}', AddUser::class)->name('add-user')->middleware('can:Menu usuarios');
    Route::get('/edit-user/{role}/{user_id}', EditUser::class)->name('edit-user')->middleware('can:Menu usuarios');
    /** RUTAS PARA MOSTRAR, AGREGAR Y EDITAR PRODUCTOS */
    Route::get('/products', Products::class)->name('products')->middleware('can:Ver productos');
    Route::get('/add-product', AddProduct::class)->name('add-product')->middleware('can:Crear productos');
    Route::get('/edit-product/{product_id}', EditProduct::class)->name('edit-product')->middleware('can:Editar productos');
    Route::get('/load-product_inventory', LoadProductInventory::class)->name('load-product-inventory')->middleware('can:Crear productos');
    /** RUTAS PARA GENERAR VENTAS DE PRODUCTOS Y CONSULTAS DE CORTE DE CAJA */
    Route::get('/sales', Sales::class)->name('sales')->middleware('can:Venta de productos');
    Route::get('/sales-reports', SalesReports::class)->name('sales-reports')->middleware('can:Historial de ventas');
    Route::get('/advanced-reports', AdvancedReports::class)->name('advanced-reports')->middleware('can:Historial de ventas');
    Route::get('/advanced-reports/pdf/{report}', [AdvancedReportExportController::class, 'exportPdf'])->name('advanced-reports-pdf')->middleware('can:Exportar reporte de ventas');
    /** RUTAS PARA MOSTRAR, AGREGAR Y EDITAR CATEGORIAS */
    Route::get('/categories', Categories::class)->name('categories')->middleware('can:Ver categorias');
    Route::get('/add-category', AddCategory::class)->name('add-category')->middleware('can:Crear categorias');
    Route::get('/edit-category/{category_id}', EditCategory::class)->name('edit-category')->middleware('can:Editar categorias');
    /** RUTAS PARA MOSTRAR, AGREGAR Y EDITAR DENOMINACIONES */
    Route::get('/denominations', Denominations::class)->name('denominations')->middleware('can:Venta de productos');
    /** RUTAS PARA MOSTRAR, AGREGAR Y EDITAR UNIDADES DE VENTA MOVILES */
    Route::get('/udvs', Udvs::class)->name('udvs')->middleware('can:Ver udvs');
    Route::get('/add-udv', AddUdv::class)->name('add-udv')->middleware('can:Crear udvs');
    Route::get('/edit-udv/{udv_id}', EditUdv::class)->name('edit-udv')->middleware('can:Editar udvs');
    Route::get('/udv-products/{udv_id}', UdvProducts::class)->name('udv-products')->middleware('can:Ver productos');
    Route::get('/cargo-details/{udv_id}', CargoDetails::class)->name('cargo-details')->middleware('can:Historial de carga');
    /** RUTAS PARA CONFIGURACIONES EXTRAS DEL SISTEMA */
    Route::get('/settings', Settings::class)->name('settings')->middleware('can:Editar configuracion');
    /** RUTAS PARA DATOS DE PROVEEDORES */
    Route::get('/providers', Providers::class)->name('providers')->middleware('can:Ver proveedores');
    Route::get('/add-provider', AddProvider::class)->name('add-provider')->middleware('can:Crear proveedores');
    Route::get('/edit-provider/{provider_id}', EditProvider::class)->name('edit-provider')->middleware('can:Editar proveedores');
    /** RUTAS PARA MERMAS */
    Route::get('/losses/{product_id}', Losses::class)->name('losses')->middleware('can:Agregar mermas');
    /** RUTAS PARA GASTOS */
    Route::get('/bills', Bills::class)->name('bills')->middleware('can:Ver gastos');
    Route::get('/add-bill/{udv_id}', AddBill::class)->name('add-bill')->middleware('can:Crear gastos');
    Route::get('/edit-bill/{bill_id}', EditBill::class)->name('edit-bill')->middleware('can:Editar gastos');
    /** RUTAS PARA PROMOCIONES */
    Route::get('/promotions', Promotions::class)->name('promotions')->middleware('can:Ver promociones');
    Route::get('/add-promotion', AddPromotion::class)->name('add-promotion')->middleware('can:Crear promociones');
    Route::get('/edit-promotion/{promotion_id}', EditPromotion::class)->name('edit-promotion')->middleware('can:Editar promociones');



    /** GENERACION DE QRS DE CLIENTE */
    Route::get('qrcode/{user_id}', [QRController::class, 'generateQrCode'])->name('generateQr');
    /** GENERACION DE REPORTES DE VENTAS EN PDF */
    Route::get('sales-report-by-date-pdf/{reportType}/{from}/{to}', [ExportController::class, 'exportPDF'])->name('sales-report-by-date-pdf')->middleware('can:Exportar reporte de ventas');
    Route::get('daily-sales-report-pdf/{reportType}', [ExportController::class, 'exportPDF'])->name('daily-sales-report-pdf')->middleware('can:Exportar reporte de ventas');
    /** GENERACION DE REPORTES DE VENTAS EN EXCEL */
    Route::get('sales-report-by-date-excel/{reportType}/{from}/{to}', [ExportController::class, 'exportExcel'])->name('sales-report-by-date-excel')->middleware('can:Exportar reporte de ventas');
    Route::get('daily-sales-report-excel/{reportType}', [ExportController::class, 'exportExcel'])->name('daily-sales-report-excel')->middleware('can:Exportar reporte de ventas');

    /** GENERACION DE TICKET DE REPORTES DE VENTAS EN PDF */
    Route::get('ticket-sales-report-pdf/{reportType}/{from?}/{to?}', [ExportController::class, 'exportTicketPDF'])->name('ticket-sales-report-pdf')->middleware('can:Exportar reporte de ventas');

    /** GENERACION DE REPORTE DE VISITAS DE TIENDAS EN PDF */
    Route::get('visits-report-pdf/{reportType}/{from?}', [ExportController::class, 'exportVisitsPDF'])->name('visits-report-pdf')->middleware('can:Exportar reporte de ventas');

    Route::get('sales/print', [PrinterController::class, 'print'])->name('sales.print');
});

Route::get('/testing', function () {
    // $setting = new Setting();
    // $setting->slug = 'descuento-udv';
    // $setting->column_name = 'Descuento por producto UDV ($)';
    // $setting->value = 100;
    // $setting->save();

    // $oldSetting = Setting::where('column_name','Descuento')->first();
    // $oldSetting->slug = 'descuento-sat';
    // $oldSetting->column_name = 'Descuento general SAT (%)';
    // $oldSetting->update();

    $products = Product::get();
    foreach($products as $product) {
        $product->price = ceil($product->price);
        $product->update();
    }

    $udv_products = UdvProduct::get();
    foreach($udv_products as $udv_product) {
        $udv_product->price = ceil($udv_product->price);
        $udv_product->update();
    }
});

