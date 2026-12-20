<?php

use App\Http\Controllers\CommentController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RecipeController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\RecipeDetailController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecipeEditController;

Route::get('/', [RecipeController::class, 'home']);

Route::get('/login', [LoginController::class, 'showLogin'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::get('/register', [LoginController::class, 'showRegister']);
Route::post('/register', [LoginController::class, 'register']);
Route::post('/logout', [LoginController::class, 'logout']);

Route::get('/recipe', [RecipeController::class, 'index']);
Route::post('/recipes/{id}/like', [RecipeController::class, 'toggleLike']);
Route::post('/recipes/{id}/save', [RecipeController::class, 'toggleSave']);

Route::get('/recipedetail/{id}', [RecipeController::class, 'show']);

Route::get('/saved', [RecipeController::class, 'saved']);
Route::get('/liked', [RecipeController::class, 'liked']);

Route::get('/post', [RecipeController::class, 'create'])->name('recipes.create');
Route::post('/post', [RecipeController::class, 'store'])->name('recipes.store');

Route::get('/profile', [ProfileController::class, 'show']);
Route::get('/profile', [ProfileController::class, 'show']);
Route::get('/profile/edit', [ProfileController::class, 'edit']);
Route::put('/profile', [ProfileController::class, 'update']);

Route::get('/recipedetail/{id}', [RecipeDetailController::class, 'show']);
Route::post('/recipes/{id}/comments', [CommentController::class, 'store']);
Route::delete('/recipes/{id}', [ProfileController::class, 'destroyRecipe']);

Route::put('/comments/{commentId}', [CommentController::class, 'update']);
Route::delete('/comments/{commentId}', [CommentController::class, 'destroy']);
Route::post('/comments/{commentId}/replies', [CommentController::class, 'reply']);
Route::delete('/replies/{replyId}', [CommentController::class, 'destroyReply']);
Route::put('/replies/{replyId}', [CommentController::class, 'updateReply']);

Route::get('/recipes/{id}/edit', [RecipeEditController::class, 'edit']);
Route::put('/recipes/{id}', [RecipeEditController::class, 'update']);
