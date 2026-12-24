<?php

use App\Support\PostmanCollection;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/uebersicht');

Route::get('/openapi/staffing-v1.json', fn () => response()->file(base_path('openapi/staffing-v1.json'), ['Content-Type' => 'application/json']))->name('openapi');

Route::get('/api/postman.json', fn () => response()->json(PostmanCollection::build(), 200, ['Content-Disposition' => 'attachment; filename="eduksx-staffing.postman_collection.json"'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))->name('postman');
