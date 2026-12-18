@props(['action', 'title', 'count' => 0, 'recentLabel' => 'Recently saved'])
@php
    $categories = ['Quick & easy', 'Breakfast', 'Lunch', 'Dinner', 'Dessert', 'Snack', 'Appetizer', 'Beverage', 'Vegetarian'];
    $levels = ['easy', 'medium', 'hard'];

    // clicking an active chip removes that filter; clicking another one sets it
    $toggle = fn ($key, $value) => request()->fullUrlWithQuery([$key => request($key) === $value ? null : $value]);

    $chip = 'inline-flex items-center rounded-full border px-4 py-1.5 text-sm font-medium transition';
    $on   = 'border-[#e77c4f] bg-[#e77c4f] text-white shadow-sm';
    $off  = 'border-stone-300 bg-white text-green-900 hover:border-[#e77c4f] hover:text-[#e77c4f]';
@endphp

{{-- filter box --}}
<div class="mb-8 rounded-2xl border border-[#eadfc4] bg-[#faf1dd] px-6 py-5">
    <div class="grid grid-cols-[5rem_1fr] items-center gap-x-4 gap-y-3">
        <span class="text-sm font-semibold text-green-900">Category</span>
        <div class="flex flex-wrap gap-2">
            @foreach ($categories as $c)
                <a href="{{ $toggle('category', $c) }}"
                   class="{{ $chip }} {{ request('category') === $c ? $on : $off }}">{{ $c }}</a>
            @endforeach
        </div>

        <span class="text-sm font-semibold text-green-900">Level</span>
        <div class="flex flex-wrap items-center gap-2">
            @foreach ($levels as $l)
                <a href="{{ $toggle('level', $l) }}"
                   class="{{ $chip }} capitalize {{ request('level') === $l ? $on : $off }}">{{ $l }}</a>
            @endforeach
            <a href="{{ $action }}" class="ml-auto text-sm text-stone-500 underline hover:text-[#e77c4f]">Clear all</a>
        </div>
    </div>
</div>

{{-- heading row: title + count on the left, sort on the right --}}
<form method="GET" action="{{ $action }}" class="mb-5 flex items-end justify-between">
    @foreach (['category', 'level'] as $key)
        @if (request($key))
            <input type="hidden" name="{{ $key }}" value="{{ request($key) }}">
        @endif
    @endforeach

    <div class="flex items-baseline gap-3">
        <h1 class="text-2xl font-bold text-green-900">{{ $title }}</h1>
        <span class="text-sm text-stone-500">{{ $count }} {{ $count === 1 ? 'recipe' : 'recipes' }}</span>
    </div>

    <div class="relative">
        <select name="sort" onchange="this.form.submit()"
                class="cursor-pointer appearance-none bg-transparent py-1 pl-2 pr-7 text-sm text-stone-600 focus:outline-none">
            <option value="recent" @selected(!in_array(request('sort'), ['liked', 'duration']))>{{ $recentLabel }}</option>
            <option value="duration" @selected(request('sort') === 'duration')>Duration (shortest first)</option>
            <option value="liked" @selected(request('sort') === 'liked')>Most liked</option>
        </select>
        <svg class="pointer-events-none absolute right-1 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-500"
             xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
        </svg>
    </div>
</form>