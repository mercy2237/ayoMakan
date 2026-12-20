@extends('whole.master')
@section('content')
@include('components.header')

@php
    $heroes = $heroes ?? collect();
@endphp

{{-- HERO --}}
<section class="w-full mx-auto grid max-w-6xl items-center gap-10 px-5 py-12 md:grid-cols-2">
    <div>
        <h1 class="text-4xl font-bold leading-tight text-green-950 md:text-5xl">
            Cook with what<br>you already have.
        </h1>
        <p class="mt-4 max-w-md text-lg text-stone-600">
            Tell us the ingredients in your kitchen and we'll show you recipes you can make right now.
        </p>
        <a href="/recipe"
           class="mt-6 inline-block rounded-lg bg-[#e77c4f] px-6 py-3 font-medium text-white transition hover:bg-[#dc581f]">
            Browse recipes
        </a>
    </div>

    <div id="hero-slider" class="relative aspect-[4/3] w-full overflow-hidden rounded-3xl bg-[#fff1d6]">
        @foreach ($heroes as $i => $h)
            @php
                $hImg = \Illuminate\Support\Str::startsWith($h->image_name ?? '', 'http')
                    ? $h->image_name
                    : 'https://dwndiwnhfkrmrqgkwdlo.supabase.co/storage/v1/object/public/Recipes/' . ($h->image_name ?? '');
            @endphp
            <a href="/recipedetail/{{ $h->recipe_id }}"
               class="hero-slide absolute inset-0 block transition-opacity duration-700 {{ $i === 0 ? 'opacity-100' : 'pointer-events-none opacity-0' }}">
                <img src="{{ $hImg }}" alt="{{ $h->title }}" class="h-full w-full object-cover">
                <div class="absolute inset-x-0 bottom-0 px-5 pb-10 pt-12"
                     style="background: linear-gradient(to top, rgba(0,0,0,.7), transparent);">
                    <p class="text-xs font-medium uppercase tracking-wide text-white/80">Popular recipe</p>
                    <p class="text-xl font-bold text-white">{{ $h->title }}</p>
                </div>
            </a>
        @endforeach

        @if ($heroes->count() > 1)
            <div class="absolute bottom-3 left-0 right-0 flex justify-center gap-2">
                @foreach ($heroes as $i => $h)
                    <button type="button" data-dot="{{ $i }}" aria-label="Show slide {{ $i + 1 }}"
                            class="hero-dot h-2.5 w-2.5 rounded-full bg-white/50"></button>
                @endforeach
            </div>
        @endif
    </div>
</section>

{{-- WHAT'S IN YOUR KITCHEN --}}
<section id="kitchen" class="mx-auto w-full max-w-6xl px-5">
    <x-kitchen-search action="/" :options="$ingredientOptions" :selected="$selected" anchor="#results" />
</section>

{{-- RESULTS / FAVOURITES --}}
<section id="results" class="mx-auto max-w-6xl px-5 py-12">
    <div class="mb-5 flex items-center justify-between">
        @if ($selected->isNotEmpty())
            <h2 class="text-2xl font-bold text-green-950">Recipes with {{ $selected->implode(', ') }}</h2>
            <a href="/"
               class="rounded-lg border border-green-900 px-4 py-2 text-sm font-medium text-green-900 transition hover:bg-green-900 hover:text-white">
                Clear
            </a>
        @else
            <h2 class="text-2xl font-bold text-green-950">This week's favourites</h2>
        @endif
    </div>
    @if ($recipes->isEmpty())
        <p class="rounded-xl bg-white p-6 text-stone-600">
            No recipe found with {{ $selected->implode(' + ') }}. Try removing an ingredient or picking different ones.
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

@include('components.footer')

<script>
    (function () {
        var box = document.getElementById('hero-slider');
        var slides = document.querySelectorAll('.hero-slide');
        var dots = document.querySelectorAll('.hero-dot');
        if (!box || slides.length < 2) return;

        var current = 0;
        var timer = null;

        function show(n) {
            current = (n + slides.length) % slides.length;
            slides.forEach(function (s, i) {
                s.classList.toggle('opacity-100', i === current);
                s.classList.toggle('opacity-0', i !== current);
                s.classList.toggle('pointer-events-none', i !== current);
            });
            dots.forEach(function (d, i) {
                d.classList.toggle('bg-white', i === current);
                d.classList.toggle('bg-white/50', i !== current);
            });
        }

        function stop() { if (timer) clearInterval(timer); }
        function start() {
            stop();
            timer = setInterval(function () { show(current + 1); }, 4000);
        }

        dots.forEach(function (d) {
            d.addEventListener('click', function () {
                show(parseInt(d.getAttribute('data-dot'), 10));
                start();
            });
        });
        box.addEventListener('mouseenter', stop);
        box.addEventListener('mouseleave', start);

        show(0);
        start();
    })();
</script>

@endsection