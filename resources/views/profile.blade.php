@extends('whole.master')
@section('content')
@include('components.header')

@php
    $avatar = !empty($profile->profile_pic)
        ? config('services.supabase.url') . '/storage/v1/object/public/UserProfile/' . $profile->profile_pic
        : null;

    $initial = mb_strtoupper(mb_substr($profile->username ?? '?', 0, 1));

    $joined = $profile->created_at
        ? \Carbon\Carbon::parse($profile->created_at)->format('F Y')
        : null;
@endphp

<main class="mx-auto max-w-6xl px-5 py-10">
    @if (session('success'))
        <p class="mb-6 rounded-2xl bg-green-100 px-5 py-3 text-sm font-medium text-green-900">
            {{ session('success') }}
        </p>
    @endif

    @if ($errors->has('delete'))
        <p class="mb-6 rounded-2xl bg-red-50 px-5 py-3 text-sm font-medium text-red-700">
            {{ $errors->first('delete') }}
        </p>
    @endif

    {{-- profile card --}}
    <section class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm md:p-8">
        <div class="flex flex-col items-center gap-6 md:flex-row md:items-center">

            <div class="h-28 w-28 shrink-0 overflow-hidden rounded-full border-4 border-[#fff1d6] bg-[#fff1d6]">
                @if ($avatar)
                    <img src="{{ $avatar }}" alt="{{ $profile->username }}" class="h-full w-full object-cover">
                @else
                    <div class="grid h-full w-full place-items-center text-4xl font-bold text-[#e77c4f]">
                        {{ $initial }}
                    </div>
                @endif
            </div>

            <div class="flex-1 text-center md:text-left">
                <h1 class="text-3xl font-bold text-green-950">{{ $profile->username }}</h1>
                @if ($joined)
                    <p class="mt-1 text-sm text-stone-500">Home cook since {{ $joined }}</p>
                @endif

                <div class="mt-4 flex flex-wrap justify-center gap-3 md:justify-start">
                    <a href="/profile/edit"
                    class="inline-block rounded-lg border border-stone-300 bg-white px-4 py-2 text-sm font-medium text-stone-700 transition hover:border-[#e77c4f] hover:text-[#e77c4f]">
                        Edit profile
                    </a>
                    <a href="/post"
                    class="inline-block rounded-lg bg-[#e77c4f] px-4 py-2 text-sm font-medium text-white transition hover:bg-[#dc581f]">
                        + Post a recipe
                    </a>
                </div>
            </div>
        </div>

        <div class="mt-6 grid grid-cols-2 gap-3 border-t border-stone-200 pt-6 md:grid-cols-4">

            {{-- recipes --}}
            <div class="rounded-2xl bg-[#fff8e8] px-5 py-4 text-center">
                <p class="text-2xl font-bold text-green-950">{{ $stats->recipes }}</p>
                <p class="text-xs text-stone-500">{{ $stats->recipes == 1 ? 'Recipe' : 'Recipes' }}</p>
            </div>

            {{-- liked recipes --}}
            <a href="/liked"
            class="rounded-2xl bg-[#fff8e8] px-5 py-4 text-center transition hover:-translate-y-0.5 hover:bg-[#fff1d6] hover:shadow-sm">
                <p class="text-2xl font-bold text-green-950">{{ $stats->likes_given }}</p>
                <p class="text-xs text-stone-500">Recipes liked</p>
            </a>

            {{-- saved recipes --}}
            <a href="/saved"
            class="rounded-2xl bg-[#fff8e8] px-5 py-4 text-center transition hover:-translate-y-0.5 hover:bg-[#fff1d6] hover:shadow-sm">
                <p class="text-2xl font-bold text-green-950">{{ $stats->saved }}</p>
                <p class="text-xs text-stone-500">Recipes saved</p>
            </a>

            {{-- likes received --}}
            <div class="rounded-2xl bg-[#fff8e8] px-5 py-4 text-center">
                <p class="text-2xl font-bold text-green-950">{{ $stats->likes_received }}</p>
                <p class="text-xs text-stone-500">Likes received</p>
            </div>
        </div>
    </section>

    {{-- mi recipes --}}
    <section class="mt-12">
        <div class="mb-5 flex items-baseline gap-3">
            <h2 class="text-2xl font-bold text-green-950">My recipes</h2>
            <span class="text-sm text-stone-500">{{ $stats->recipes }} {{ $stats->recipes == 1 ? 'recipe' : 'recipes' }}</span>
        </div>

        @if ($recipes->isEmpty())
            <div class="rounded-3xl border border-dashed border-stone-300 bg-[#fff8e8] px-6 py-14 text-center">
                <p class="text-lg font-semibold text-green-950">You haven't posted any recipes yet</p>
                <p class="mt-1 text-sm text-stone-600">Share your first dish with the AyoMakan community.</p>
                <a href="/post"
                   class="mt-5 inline-block rounded-lg bg-[#e77c4f] px-5 py-2.5 text-sm font-medium text-white transition hover:bg-[#dc581f]">
                    Post a recipe
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($recipes as $recipe)
                    <x-recipe-card
                        :recipe="$recipe"
                        :liked="in_array($recipe->recipe_id, $likedIds)"
                        :saved="in_array($recipe->recipe_id, $savedIds)"
                        :deletable="true" />
                @endforeach

            @if ($hasMore)
                <x-view-more :url="request()->fullUrlWithQuery(['limit' => $limit + 9])" />
            @endif
        @endif
    </section>
</main>

@include('components.footer')
@endsection