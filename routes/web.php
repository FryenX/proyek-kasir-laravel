<?php

use App\Http\Controllers\LoginController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Public login routes
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');

// Logout
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// Secured routes
Route::middleware('auth')->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('home.index');

    Route::resource('categories', CategoryController::class);
    Route::post('/categories/edit', [CategoryController::class, 'edit'])->name('categories.edit');

    Route::resource('users', UserController::class);
    Route::get('/products/restock', [ProductController::class, 'restockPage'])->name('products.restock');
    Route::post('/products/restock/submit', [ProductController::class, 'submitRestock'])->name('products.restock.submit');
    Route::resource('products', ProductController::class);
    Route::post('/products/delete-selected', [ProductController::class, 'deleteSelected'])->name('products.deleteSelected');

    Route::prefix('transactions')->name('transactions.')->controller(TransactionController::class)->group(function () {

        Route::get('/', 'index')->name('index');
        Route::get('/input', 'input')->name('input');
        Route::get('/data', 'data')->name('data');

        Route::post('/data/list', 'showTransactionsData')->name('showTransactionsData');
        Route::post('/products/list', 'productDataList')->name('productDataList');

        Route::post('/invoice/create', 'createInvoice')->name('createInvoice');
        Route::post('/detail/data', 'dataDetail')->name('dataDetail');
        Route::post('/product/check', 'checkCode')->name('checkCode');
        Route::get('/product/modal', 'viewProductData')->name('viewProductData');
        Route::post('/temp/save', 'saveTemp')->name('saveTemp');
        Route::post('/temp/delete', 'deleteItem')->name('deleteItem');
        Route::post('/temp/sum', 'sumTotal')->name('sumTotal');
        Route::post('/temp/cancel', 'cancelTransaction')->name('cancel');

        Route::post('/payment/modal', 'payment')->name('payment');
        Route::post('/payment/save', 'saveData')->name('saveData');
        Route::post('/payment/transfer', 'paymentTransfer')->name('paymentTransfer');

        Route::post('/invoice/print', 'printInvoice')->name('printInvoice');
        Route::delete('/delete', 'deleteTransaction')->name('delete');
        Route::get('/export/csv', 'exportToCSV')->name('exportToCSV');
    });

    Route::get('/user-sales', [App\Http\Controllers\UserSaleController::class, 'index'])->name('usersales.index');
    Route::get('/home/data', [HomeController::class, 'data'])->name('home.data');
});
