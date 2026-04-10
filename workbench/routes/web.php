<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'package' => 'PaymentOS',
        'status' => 'ready',
    ]);
});
