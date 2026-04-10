<?php

use Illuminate\Support\Facades\Route;

Route::prefix('api')->middleware('api')->group(__DIR__.'/../../routes/api.php');
