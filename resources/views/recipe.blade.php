@extends('whole.master')
@section('content')
@include('components.header')

<div class="container">
    <h1>All Recipes</h1>

    @if ($recipes->isEmpty())
        <p>No recipes found.</p>
    @else
        <div class="recipe-grid">
            @foreach ($recipes as $recipe)
                <x-recipe-card :recipe="$recipe" />
            @endforeach
        </div>
    @endif
</div>