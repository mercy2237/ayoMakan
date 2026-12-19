@extends('whole.master')
@section('content')
@include('components.header')

<div class="mx-auto max-w-6xl px-5 py-6">
    <x-recipe-filters action="/saved" title="Saved Recipes" :count="$total" recent-label="Recently saved" />
    <x-search-bar action="/saved" placeholder="Search saved recipes..."/>
    @if ($recipes->isEmpty())
        <p class="text-stone-500">You haven't saved any recipes yet.</p>
    @else
        <div class="grid grid-cols-[repeat(auto-fill,minmax(240px,1fr))] gap-5">
            @foreach ($recipes as $recipe)
                <x-recipe-card
                    :recipe="$recipe"
                    :liked="in_array($recipe->recipe_id, $likedIds)"
                    :saved="in_array($recipe->recipe_id, $savedIds)" />
            @endforeach
        </div>
    @endif
    @if ($hasMore ?? false)
        <x-view-more :url="request()->fullUrlWithQuery(['limit' => $limit + 9])" />
    @endif
</div>
@include('components.footer')
@endsection