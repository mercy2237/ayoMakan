
@props([
    'action' => null,
    'placeholder' => 'Search recipes...',
    'name' => 'search',
])

<form action="{{ $action ?? request()->url() }}" method="GET"
      class="flex items-center gap-2 mb-4 w-full">

    {{-- Preserve existing filters --}}
    @foreach (request()->except([$name,'limit']) as $key => $value)
        @if (!is_array($value))
            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
        @endif
    @endforeach

    <div class="flex items-center w-full border border-stone-300 rounded-full px-4 py-2 bg-white">

        <svg xmlns="http://www.w3.org/2000/svg"
             width="20" height="20" viewBox="0 0 24 24"
             fill="none" stroke="currentColor"
             stroke-width="2" stroke-linecap="round"
             stroke-linejoin="round"
             class="text-stone-400 mr-2">
            <circle cx="11" cy="11" r="8"/>
            <path d="m21 21-4.35-4.35"/>
        </svg>

        <input
            type="text"
            name="{{ $name }}"
            value="{{ request($name) }}"
            placeholder="{{ $placeholder }}"
            class="w-full outline-none bg-transparent text-stone-700"
        >

        <button type="submit"
                class="ml-2 text-green-900 font-medium hover:text-green-800">
            Search
        </button>
    </div>
</form>
