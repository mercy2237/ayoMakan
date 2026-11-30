<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('home');
});

Route::get('/feed', function () {
    return view('feed');
});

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