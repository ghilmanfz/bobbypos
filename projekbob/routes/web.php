<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\POSController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SalesExportController;
use App\Http\Controllers\ExcelExportController;
use App\Http\Controllers\ExportPageController;
use App\Http\Controllers\FilteredExportController;
use App\Http\Controllers\BarcodeController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Authentication Routes
Auth::routes();

Route::get('/', function () {
    return redirect('/admin');
});

// Custom login route
Route::get('/login', function () {
    return view('auth.simple-login');
})->name('login');

// POS Routes
Route::middleware(['auth'])->group(function () {
    Route::get('/pos', [POSController::class, 'index'])->name('pos.index');
    Route::get('/pos/search-products', [POSController::class, 'searchProducts'])->name('pos.search-products');
    Route::post('/pos/process-sale', [POSController::class, 'processSale'])->name('pos.process-sale');
    Route::post('/pos/add-customer', [POSController::class, 'addCustomer'])->name('pos.add-customer');
    Route::get('/pos/customers', [POSController::class, 'getCustomers'])->name('pos.customers');
    Route::get('/pos/search-customers', [POSController::class, 'searchCustomers'])->name('pos.search-customers');
    Route::get('/pos/sales-history', [POSController::class, 'salesHistory'])->name('pos.sales-history');
    Route::post('/pos/settle-sale', [POSController::class, 'settleSale'])->name('pos.settle-sale');
    Route::get('/pos/receipt/{sale}', [POSController::class, 'printReceipt'])->name('pos.receipt');
    Route::post('/pos/scan-barcode', [BarcodeController::class, 'scan'])->name('pos.scan-barcode');
    Route::get('/pos/search-invoice', [POSController::class, 'searchInvoice'])->name('pos.search-invoice');
    Route::post('/pos/process-return', [POSController::class, 'processReturn'])->name('pos.process-return');
});

// Barcode Routes
Route::middleware(['auth'])->group(function () {
    Route::get('/product/{product}/barcode/print', [BarcodeController::class, 'print'])->name('product.barcode.print');
    Route::get('/product/{product}/barcode/download', [BarcodeController::class, 'download'])->name('product.barcode.download');
});

// Sales Export Routes
Route::middleware(['auth'])->group(function () {
    Route::get('/export', [ExportPageController::class, 'index'])->name('export.page');
    Route::get('/sales/export', [SalesExportController::class, 'export'])->name('sales.export');
    Route::get('/sales/export-excel', [ExcelExportController::class, 'exportSales'])->name('sales.export.excel');
    Route::get('/sales/export-filtered', [FilteredExportController::class, 'exportFiltered'])->name('sales.export.filtered');
});

Route::get('/home', [HomeController::class, 'index'])->name('home');
