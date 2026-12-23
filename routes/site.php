<?php

use App\Http\Controllers\Site\SiteController;
use App\Http\Controllers\Tenant\AuthController;
use Illuminate\Support\Facades\Route;

/*
| Public website on the central domains (sarafbook.com): home, sign up, find your company.
| Bound to each central domain because client domains use the same paths. Use url(), not route names.
*/

Route::get('/', [SiteController::class, 'home']);
Route::get('/{page}', [SiteController::class, 'page'])->whereIn('page', SiteController::PAGES);
Route::get('/register', [SiteController::class, 'registerForm']);
Route::post('/register', [SiteController::class, 'register'])->middleware('throttle:5,10');
Route::get('/register/check', [SiteController::class, 'check'])->middleware('throttle:60,1');
Route::get('/login', [SiteController::class, 'loginForm']);
Route::post('/login', [SiteController::class, 'login'])->middleware('throttle:30,1');
Route::get('/language/{locale}', [AuthController::class, 'language']);
