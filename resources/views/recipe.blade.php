@extends('whole.master')
@section('content')
@include('components.header')

<div class="mx-auto max-w-6xl px-5 py-6">
    <h1 class="mb-6 text-2xl font-bold">All Recipes</h1>

    <div class="grid grid-cols-[repeat(auto-fill,minmax(240px,1fr))] gap-5">
        @foreach ($recipes as $recipe)
            <x-recipe-card
                :recipe="$recipe"
                :liked="in_array($recipe->recipe_id, $likedIds)"
                :saved="in_array($recipe->recipe_id, $savedIds)" />
        @endforeach
    </div>
</div>