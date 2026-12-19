
@props(['action'])

@php
    $categories = [
        'Quick & easy',
        'Breakfast',
        'Lunch',
        'Dinner',
        'Dessert',
        'Snack',
        'Appetizer',
        'Beverage',
        'Vegetarian'
    ];

    $levels = ['easy', 'medium', 'hard'];

    // Clicking an active filter removes it; clicking another applies it
    $toggle = fn ($key, $value) => request()->fullUrlWithQuery([
        $key => request($key) === $value ? null : $value
    ]);

    // Shared filter button styling
    $chip = 'inline-flex items-center rounded-full border px-4 py-1.5 text-sm font-medium transition';

    // Active and inactive styling
    $on = 'border-[#e77c4f] bg-[#e77c4f] text-white shadow-sm';

    $off = 'border-stone-300 bg-white text-green-900 hover:border-[#e77c4f] hover:text-[#e77c4f]';
@endphp

{{-- Filter box --}}
<div class="mb-8 rounded-2xl border border-[#eadfc4] bg-[#faf1dd] px-6 py-5">

    <div class="grid grid-cols-[5rem_1fr] items-center gap-x-4 gap-y-3">

        {{-- Category filters --}}
        <span class="text-sm font-semibold text-green-900">Category</span>

        <div class="flex flex-wrap gap-2">
            @foreach ($categories as $c)
                <a href="{{ $toggle('category', $c) }}"
                   class="{{ $chip }} {{ request('category') === $c ? $on : $off }}">
                    {{ $c }}
                </a>
            @endforeach
        </div>

        {{-- Difficulty filters --}}
        <span class="text-sm font-semibold text-green-900">Level</span>

        <div class="flex flex-wrap items-center gap-2">
            @foreach ($levels as $l)
                <a href="{{ $toggle('level', $l) }}"
                   class="{{ $chip }} capitalize {{ request('level') === $l ? $on : $off }}">
                    {{ $l }}
                </a>
            @endforeach

            {{-- Clear all filters --}}
            <a href="{{ $action }}"
               class="ml-auto text-sm text-stone-500 underline hover:text-[#e77c4f]">
                Clear all
            </a>
        </div>

    </div>
</div>
