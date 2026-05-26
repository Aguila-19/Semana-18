<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\API\ProductoController;
use App\Http\Controllers\API\VentaController;

Route::get('/productos', [ProductoController::class, 'index']);
Route::get('/ventas', [VentaController::class, 'index']);
Route::post('/ventas', [VentaController::class, 'store']);
