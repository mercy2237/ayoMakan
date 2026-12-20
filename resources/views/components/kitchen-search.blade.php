@props([
    'action' => '/',
    'options' => [],
    'selected' => [],
    'anchor' => '#results',
])

@php
    $uid = 'kitchen-' . \Illuminate\Support\Str::random(6);
    $selectedList = collect($selected)->values()->all();
@endphp

{{-- What's in your kitchen? Only uses `ingredients`, never search/category/level --}}
<div id="{{ $uid }}" class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm">
    <h2 class="mb-3 text-lg font-bold text-green-950">What's in your kitchen?</h2>

    <div class="flex flex-wrap items-start gap-3">
        <div class="relative w-full sm:w-72">
            <input data-role="input" type="text" autocomplete="off"
                   placeholder="Search ingredient..."
                   class="w-full rounded-lg border border-stone-300 px-4 py-2 outline-none focus:border-[#e77c4f]">
            <div data-role="list"
                 class="absolute z-10 mt-1 hidden max-h-60 w-full overflow-y-auto rounded-lg border border-stone-200 bg-white shadow-lg"></div>
        </div>

        <div data-role="chips" class="flex flex-1 flex-wrap items-center gap-2"></div>

        <button data-role="find" type="button"
                class="rounded-lg bg-green-900 px-5 py-2 text-white transition hover:bg-green-800 disabled:cursor-not-allowed disabled:opacity-40"
                disabled>
            Find recipe
        </button>
    </div>
</div>

<script>
    (function () {
        var root = document.getElementById(@json($uid));
        if (!root) return;

        var ingredients = @json($options);
        var selected = @json($selectedList);
        var action = @json($action);
        var anchor = @json($anchor);

        var input = root.querySelector('[data-role="input"]');
        var list = root.querySelector('[data-role="list"]');
        var chips = root.querySelector('[data-role="chips"]');
        var findBtn = root.querySelector('[data-role="find"]');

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

        // Builds a fresh URL with ONLY the ingredients, so nothing from the search bar carries over
        findBtn.addEventListener('click', function () {
            if (!selected.length) return;
            window.location.href = action + '?ingredients=' + encodeURIComponent(selected.join(',')) + anchor;
        });
    })();
</script>
