<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home.index');
Route::resource('categories', CategoryController::class);
Route::get('/test-categories', function() {
    return App\Models\Category::all();
});
Route::post('/categories/edit', [CategoryController::class, 'edit'])->name('categories.edit');

