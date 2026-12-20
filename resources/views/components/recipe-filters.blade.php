@props(['action', 'title', 'count' => 0, 'recentLabel' => 'Recently saved'])

{{-- heading row: title + count on the left, sort on the right --}}
<form method="GET" action="{{ $action }}" class="mb-5 flex items-end justify-between">
    @foreach (['search', 'category', 'level'] as $key)
        @if (request()->filled($key) && !is_array(request($key)))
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
