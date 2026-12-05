<?php

use App\Http\Controllers\SeoController;
use Illuminate\Support\Facades\Route;

Route::get('/robots.txt', [SeoController::class, 'robots']);
Route::get('/sitemap.xml', [SeoController::class, 'sitemap']);
Route::get('/llms.txt', [SeoController::class, 'llms']);
Route::get('/llms-full.txt', [SeoController::class, 'llmsFull']);
Route::get('/{key}.txt', [SeoController::class, 'indexNowKey'])->where('key', 'forma[a-f0-9]{16,64}');

Route::fallback([SeoController::class, 'spa']);
