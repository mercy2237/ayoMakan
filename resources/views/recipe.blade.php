@extends('whole.master')
@section('content')
@include('components.header')

<div class="mx-auto max-w-6xl px-5 py-6">
    <x-recipe-filter-chips action="/recipe" />
    <x-search-bar action="/recipe"/>
    <h1 class="mb-6 text-2xl font-bold text-green-900">All Recipes</h1>

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($recipes as $recipe)
            <x-recipe-card
                :recipe="$recipe"
                :liked="in_array($recipe->recipe_id, $likedIds)"
                :saved="in_array($recipe->recipe_id, $savedIds)" />
        @endforeach
    </div>
    @if ($hasMore ?? false)
        <x-view-more :url="'/recipe?limit=' . ($limit + 9)" />
    @endif
</div>
@include('components.footer')
@endsection