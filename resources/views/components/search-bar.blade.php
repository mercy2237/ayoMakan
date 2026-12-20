@props([
    'action' => null,
    'placeholder' => 'Search recipes...',
    'name' => 'search',
    'keep' => [],   // extra params to keep on submit, e.g. ['sort'] (never `ingredients`)
])

@php
    $categories = ['Quick & easy', 'Breakfast', 'Lunch', 'Dinner', 'Dessert', 'Snack', 'Appetizer', 'Beverage', 'Vegetarian'];
    $levels = ['easy', 'medium', 'hard'];

    $advancedOpen = request()->filled('category') || request()->filled('level');

    $chip = 'inline-flex items-center rounded-full border px-4 py-1.5 text-sm font-medium transition';
    $on   = 'border-[#e77c4f] bg-[#e77c4f] text-white shadow-sm';
    $off  = 'border-stone-300 bg-white text-green-900 hover:border-[#e77c4f] hover:text-[#e77c4f]';
@endphp

{{-- Main search: only uses search + advanced filters (category, level) --}}
<form action="{{ $action ?? request()->url() }}" method="GET" data-search-form class="mb-6 w-full"
      data-on="{{ $on }}" data-off="{{ $off }}">

    @foreach ($keep as $key)
        @if (request()->filled($key) && !is_array(request($key)))
            <input type="hidden" name="{{ $key }}" value="{{ request($key) }}">
        @endif
    @endforeach

    <div class="flex items-center gap-2">
        <div class="flex w-full items-center rounded-full border border-stone-300 bg-white px-4 py-2">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"
                 fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                 stroke-linejoin="round" class="mr-2 text-stone-400">
                <circle cx="11" cy="11" r="8"/>
                <path d="m21 21-4.35-4.35"/>
            </svg>

            <input type="text" name="{{ $name }}" value="{{ request($name) }}"
                   placeholder="{{ $placeholder }}"
                   class="w-full bg-transparent text-stone-700 outline-none">

            <button type="submit" class="ml-2 font-medium text-green-900 hover:text-green-800">
                Search
            </button>
        </div>

        <button type="button" data-advanced-toggle aria-expanded="{{ $advancedOpen ? 'true' : 'false' }}"
                class="inline-flex shrink-0 items-center gap-1 rounded-full border border-green-900 px-4 py-2 text-sm font-medium text-green-900 transition hover:bg-green-900 hover:text-white">
            Advanced
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                 stroke="currentColor" class="h-4 w-4 transition {{ $advancedOpen ? 'rotate-180' : '' }}">
                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
            </svg>
        </button>
    </div>

    {{-- Advanced filters --}}
    <div data-advanced-panel
         class="{{ $advancedOpen ? '' : 'hidden' }} mt-3 rounded-2xl border border-[#eadfc4] bg-[#faf1dd] px-6 py-5">
        <div class="grid grid-cols-[5rem_1fr] items-center gap-x-4 gap-y-3">

            <span class="text-sm font-semibold text-green-900">Category</span>
            <div class="flex flex-wrap gap-2">
                @foreach ($categories as $c)
                    <button type="button" data-filter="category" data-value="{{ $c }}"
                            class="{{ $chip }} {{ request('category') === $c ? $on : $off }}">{{ $c }}</button>
                @endforeach
            </div>

            <span class="text-sm font-semibold text-green-900">Level</span>
            <div class="flex flex-wrap items-center gap-2">
                @foreach ($levels as $l)
                    <button type="button" data-filter="level" data-value="{{ $l }}"
                            class="{{ $chip }} capitalize {{ request('level') === $l ? $on : $off }}">{{ $l }}</button>
                @endforeach
                <a href="{{ $action ?? request()->url() }}"
                   class="ml-auto text-sm text-stone-500 underline hover:text-[#e77c4f]">Clear all</a>
            </div>
        </div>

        <input type="hidden" name="category" value="{{ request('category') }}" @disabled(!request('category'))>
        <input type="hidden" name="level" value="{{ request('level') }}" @disabled(!request('level'))>
    </div>
</form>

@once
<script>
    (function () {
        document.addEventListener('click', function (e) {
            var toggle = e.target.closest('[data-advanced-toggle]');
            if (toggle) {
                var form = toggle.closest('[data-search-form]');
                var panel = form.querySelector('[data-advanced-panel]');
                var open = !panel.classList.toggle('hidden');
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                toggle.querySelector('svg').classList.toggle('rotate-180', open);
                return;
            }

            var chip = e.target.closest('[data-filter]');
            if (!chip) return;

            var f = chip.closest('[data-search-form]');
            var name = chip.getAttribute('data-filter');
            var hidden = f.querySelector('input[type="hidden"][name="' + name + '"]');
            var on = f.getAttribute('data-on').split(' ');
            var off = f.getAttribute('data-off').split(' ');

            // clicking the active chip removes it; clicking another one sets it
            hidden.value = hidden.value === chip.getAttribute('data-value') ? '' : chip.getAttribute('data-value');
            hidden.disabled = hidden.value === '';

            f.querySelectorAll('[data-filter="' + name + '"]').forEach(function (b) {
                var active = hidden.value !== '' && b.getAttribute('data-value') === hidden.value;
                on.forEach(function (c) { b.classList.toggle(c, active); });
                off.forEach(function (c) { b.classList.toggle(c, !active); });
            });
        });
    })();
</script>
@endonce
