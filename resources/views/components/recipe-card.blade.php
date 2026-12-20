@props(['recipe', 'liked' => false, 'saved' => false, 'have' => ''])

@php
    $img = \Illuminate\Support\Str::startsWith($recipe->image_name ?? '', 'http')
        ? $recipe->image_name
        : 'https://dwndiwnhfkrmrqgkwdlo.supabase.co/storage/v1/object/public/Recipes/' . ($recipe->image_name ?? '');

    $detailUrl = '/recipedetail/' . $recipe->recipe_id . ($have ? '?have=' . urlencode($have) : '');
@endphp

<div class="relative overflow-hidden rounded-3xl border border-stone-200 bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-lg">

    {{-- Image (links to detail page) --}}
    <a href="{{ $detailUrl }}" class="block">
        <img src="{{ $img }}" alt="{{ $recipe->title }}" class="h-56 w-full object-cover">
    </a>

    <!-- {{-- Badge --}}
    @if (($recipe->like_count ?? 0) >= 100)
        <span class="absolute left-4 top-4 rounded-full bg-green-100 px-4 py-2 text-sm font-semibold text-green-900">
            Community favorite
        </span>
    @endif -->

    {{-- Bookmark button --}}
    <button type="button"
            data-url="/recipes/{{ $recipe->recipe_id }}/save"
            data-action="save"
            aria-label="Save recipe"
            class="absolute right-4 top-4 flex h-12 w-12 items-center justify-center rounded-full bg-white text-green-900 shadow">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"
             class="h-6 w-6 {{ $saved ? 'fill-current' : 'fill-none' }}">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M17.593 3.322c1.1.128 1.907 1.077 1.907 2.185V21L12 17.25 4.5 21V5.507c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0 1 11.186 0Z" />
        </svg>
    </button>

    {{-- Body --}}
    <div class="px-6 pb-5 pt-4">
        <a href="{{ $detailUrl }}">
            <h3 class="text-xl font-bold text-green-950">{{ $recipe->title }}</h3>
        </a>
        @if (!empty($recipe->username))
            <p class="mt-1 text-stone-500">by {{ $recipe->username }}</p>
        @elseif (($recipe->role ?? null) === 'Admin')
            <p class="mt-1 text-stone-500">by Admin</p>
        @endif

        <div class="mt-5 flex items-center justify-between text-stone-500">
            @if (!empty($recipe->description))
                <p class="text-sm text-neutral-600">
                    {{ \Illuminate\Support\Str::limit($recipe->description, 80) }}
                </p>
            @else()
                <p class="mb-1.5 text-sm text-neutral-500">No Desc</p>
            @endif

            <button type="button"
                    data-url="/recipes/{{ $recipe->recipe_id }}/like"
                    data-action="like"
                    aria-label="Like recipe"
                    class="flex items-center gap-2 text-orange-600">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"
                     class="h-6 w-6 {{ $liked ? 'fill-current' : 'fill-none' }}">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                </svg>
                <span class="like-count text-stone-500">{{ $recipe->like_count ?? 0 }}</span>
            </button>
        </div>
    </div>
</div>
