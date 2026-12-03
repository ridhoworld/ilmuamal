<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'app' => 'Ilmu&Amal API',
        'status' => 'ok',
    ]);
});
