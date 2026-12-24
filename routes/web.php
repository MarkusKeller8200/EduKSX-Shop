<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => Inertia::render('start'))->name('start');

Route::get('/openapi/shop-v1.json', fn () => response()->file(base_path('openapi/shop-v1.json'), ['Content-Type' => 'application/json']))->name('openapi');
