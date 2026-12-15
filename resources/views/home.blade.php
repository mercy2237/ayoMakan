@extends('whole.master')
@section('content')
@include('components.header')

@php
    $heroes = $heroes ?? collect();
@endphp

{{-- HERO --}}
<section class="mx-auto grid max-w-6xl items-center gap-10 px-5 py-12 md:grid-cols-2">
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
<section id="kitchen" class="mx-auto max-w-6xl px-5">
    <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm">
        <h2 class="mb-3 text-lg font-bold text-green-950">What's in your kitchen?</h2>

        <div class="flex flex-wrap items-start gap-3">
            <div class="relative w-full sm:w-72">
                <input id="ingredient-input" type="text" autocomplete="off"
                       placeholder="Search ingredient..."
                       class="w-full rounded-lg border border-stone-300 px-4 py-2 outline-none focus:border-[#e77c4f]">
                <div id="ingredient-list"
                     class="absolute z-10 mt-1 hidden max-h-60 w-full overflow-y-auto rounded-lg border border-stone-200 bg-white shadow-lg"></div>
            </div>

            <div id="ingredient-chips" class="flex flex-1 flex-wrap items-center gap-2"></div>

            <button id="find-recipe" type="button"
                    class="rounded-lg bg-green-900 px-5 py-2 text-white transition hover:bg-green-800 disabled:cursor-not-allowed disabled:opacity-40"
                    disabled>
                Find recipe
            </button>
        </div>
    </div>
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
                    :liked="in_array($recipe->recipe_id, $likedIds)"
                    :saved="in_array($recipe->recipe_id, $savedIds)" />
            @endforeach
        </div>

        @if ($hasMore ?? false)
            @php
                $moreUrl = '/?limit=' . ($limit + 9);
                if ($selected->isNotEmpty()) {
                    $moreUrl .= '&ingredients=' . urlencode($selected->implode(','));
                }
            @endphp
            <div class="mt-8 text-center">
                <a id="view-more" href="{{ $moreUrl }}"
                   class="inline-block rounded-lg border border-green-900 px-6 py-2 text-sm font-medium text-green-900 transition hover:bg-green-900 hover:text-white">
                    View more
                </a>
            </div>
        @endif
    @endif
</section>

{{-- FOOTER --}}
<footer class="border-t border-gray-300 bg-[#fff8e8] py-6 text-center text-sm text-stone-600">
    &copy; {{ date('Y') }} AyoMakan. Cook with what you have.
</footer>

<script>
    (function () {
        var ingredients = @json($ingredientOptions ?? []);

        var input = document.getElementById('ingredient-input');
        var list = document.getElementById('ingredient-list');
        var chips = document.getElementById('ingredient-chips');
        var findBtn = document.getElementById('find-recipe');

        var selected = @json($selected ?? []);

        function renderList() {
            var q = input.value.trim().toLowerCase();
            var matches = ingredients.filter(function (name) {
                return selected.indexOf(name) === -1 && name.indexOf(q) !== -1;
            }).sort(function (a, b) {
                return (b.indexOf(q) === 0) - (a.indexOf(q) === 0);
            }).slice(0, 30);

            list.innerHTML = '';
            if (!matches.length) { list.classList.add('hidden'); return; }

            matches.forEach(function (name) {
                var row = document.createElement('button');
                row.type = 'button';
                row.className = 'flex w-full items-center justify-between px-4 py-2 text-left hover:bg-[#fff8e8]';

                var label = document.createElement('span');
                label.textContent = name;
                var plus = document.createElement('span');
                plus.textContent = '+';
                plus.className = 'text-lg text-[#e77c4f]';

                row.appendChild(label);
                row.appendChild(plus);
                row.addEventListener('click', function () { addIngredient(name); });
                list.appendChild(row);
            });
            list.classList.remove('hidden');
        }

        function renderChips() {
            chips.innerHTML = '';
            selected.forEach(function (name) {
                var chip = document.createElement('span');
                chip.className = 'inline-flex items-center gap-2 rounded-full bg-[#fff1d6] px-3 py-1 text-sm text-green-950';
                chip.textContent = name;

                var x = document.createElement('button');
                x.type = 'button';
                x.textContent = '\u00d7';
                x.setAttribute('aria-label', 'Remove ' + name);
                x.className = 'text-stone-500 hover:text-[#dc581f]';
                x.addEventListener('click', function () { removeIngredient(name); });

                chip.appendChild(x);
                chips.appendChild(chip);
            });
            findBtn.disabled = selected.length === 0;
        }

        function addIngredient(name) {
            if (selected.indexOf(name) === -1) selected.push(name);
            input.value = '';
            renderChips();
            renderList();
            input.focus();
        }

        function removeIngredient(name) {
            selected = selected.filter(function (n) { return n !== name; });
            renderChips();
        }

        renderChips();

        input.addEventListener('input', renderList);
        input.addEventListener('focus', renderList);
        document.addEventListener('click', function (e) {
            if (!list.contains(e.target) && e.target !== input) list.classList.add('hidden');
        });

        findBtn.addEventListener('click', function () {
            if (!selected.length) return;
            window.location.href = '/?ingredients=' + encodeURIComponent(selected.join(',')) + '#results';
        });

        var moreBtn = document.getElementById('view-more');
        if (moreBtn) {
            moreBtn.addEventListener('click', function () {
                try { sessionStorage.setItem('keepScroll', String(window.scrollY)); } catch (e) {}
            });
        }
        try {
            var savedY = sessionStorage.getItem('keepScroll');
            if (savedY !== null) {
                sessionStorage.removeItem('keepScroll');
                window.scrollTo(0, parseInt(savedY, 10));
            }
        } catch (e) {}
    })();
</script>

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