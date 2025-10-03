<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Models\Lesson;
use App\Models\QuizzResult;

Route::middleware('auth')->get('/user', function (Request $request) {
    return $request->user();
});


