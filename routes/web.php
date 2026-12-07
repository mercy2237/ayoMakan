<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RecipeController;

Route::get('/', function () {
    return view('home');
});

Route::get('/recipe', [RecipeController::class, 'index']);
Route::get('/recipedetail/{id}', [RecipeController::class, 'show']);

Route::get('/recipedetail', function () {
    return view('recipedetail');
});

Route::get('/saved', function () {
    return view('saved');
});

Route::get('/liked', function () {
    return view('liked');

});

Route::get('/post', function () {
    return view('post');
});

Route::get('/profile', function () {
    return view('profile');
});