@extends('whole.master')
@section('content')
@include('components.header')

<div class="mx-auto w-full max-w-6xl px-5 py-6">
    {{-- 1. main search (keywords + advanced filters) --}}
    <x-search-bar action="/recipe" />

    {{-- 2. what's in your kitchen (ingredients only) --}}
    <x-kitchen-search action="/recipe" :options="$ingredientOptions" :selected="$selected" anchor="#results" />

    {{-- results --}}
    <section id="results" class="mt-8">
        <div class="mb-6 flex items-center justify-between">
            @if ($selected->isNotEmpty())
                <h1 class="text-2xl font-bold text-green-900">Recipes with {{ $selected->implode(', ') }}</h1>
                <a href="/recipe"
                   class="rounded-lg border border-green-900 px-4 py-2 text-sm font-medium text-green-900 transition hover:bg-green-900 hover:text-white">
                    Clear
                </a>
            @else
                <h1 class="text-2xl font-bold text-green-900">All Recipes</h1>
            @endif
        </div>

        @if ($recipes->isEmpty())
            <p class="rounded-xl bg-white p-6 text-stone-600">
                @if ($selected->isNotEmpty())
                    No recipe found with {{ $selected->implode(' + ') }}. Try removing an ingredient or picking different ones.
                @else
                    No recipes found. Try different keywords or filters.
                @endif
            </p>
        @else
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($recipes as $recipe)
                    <x-recipe-card
                        :recipe="$recipe"
                        :have="$selected->implode(',')"
                        :liked="in_array($recipe->recipe_id, $likedIds)"
                        :saved="in_array($recipe->recipe_id, $savedIds)" />
                @endforeach
            </div>

            @if ($hasMore ?? false)
                <x-view-more :url="request()->fullUrlWithQuery(['limit' => $limit + 9])" />
            @endif
        @endif
    </section>
</div>
@include('components.footer')
@endsection
