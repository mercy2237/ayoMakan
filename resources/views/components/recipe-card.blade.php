@props(['recipe', 'liked' => false, 'saved' => false, 'have' => '', 'deletable' => false])

@php
    $img = \Illuminate\Support\Str::startsWith($recipe->image_name ?? '', 'http')
        ? $recipe->image_name
        : 'https://dwndiwnhfkrmrqgkwdlo.supabase.co/storage/v1/object/public/Recipes/' . ($recipe->image_name ?? '');

    $detailUrl = '/recipedetail/' . $recipe->recipe_id . ($have ? '?have=' . urlencode($have) : '');
    // cooking_time is stored as "HH:MM:SS"
    $minutes = null;
    if (!empty($recipe->cooking_time)) {
        $p = array_map('intval', explode(':', $recipe->cooking_time));
        $minutes = ($p[0] ?? 0) * 60 + ($p[1] ?? 0);
    }

    // same rules as the level filter
    $level = match (true) {
        $minutes === null => null,
        $minutes <= 30    => 'Easy',
        $minutes <= 60    => 'Medium',
        default           => 'Hard',
    };

    $levelColor = match ($level) {
        'Easy'   => 'bg-green-100 text-green-900',
        'Medium' => 'bg-amber-100 text-amber-800',
        'Hard'   => 'bg-red-100 text-red-800',
        default  => '',
    };

    $timeLabel = $minutes === null
        ? null
        : ($minutes >= 60
            ? intdiv($minutes, 60) . ' h' . ($minutes % 60 ? ' ' . ($minutes % 60) . ' min' : '')
            : $minutes . ' min');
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
    
    @if ($deletable)
        <form method="POST" action="/recipes/{{ $recipe->recipe_id }}"
            onsubmit="return confirm('Delete this recipe? This cannot be undone.');"
            class="absolute left-4 top-4">
            @csrf
            @method('DELETE')
            <button type="submit" aria-label="Delete recipe" title="Delete recipe"
                    class="flex h-12 w-12 items-center justify-center rounded-full bg-white text-stone-500 shadow transition hover:bg-red-50 hover:text-red-600">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-6 w-6">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                </svg>
            </button>
        </form>

        <a href="/recipes/{{ $recipe->recipe_id }}/edit"
            aria-label="Edit recipe" title="Edit recipe"
            class="absolute left-[4.75rem] top-4 flex h-12 w-12 items-center justify-center rounded-full bg-white text-stone-500 shadow transition hover:bg-orange-50 hover:text-[#e77c4f]">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-6 w-6">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                </svg>
        </a>
    @endif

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
        <div class="mt-1 flex flex-nowrap items-center gap-x-2 gap-y-1 text-stone-500">
            @if (!empty($recipe->username))
                <span>by {{ $recipe->username }}</span>
            @elseif (($recipe->role ?? null) === 'Admin')
                <span>by Admin</span>
            @endif

            @if ($timeLabel)
                <span>·</span>
                <span class="inline-flex items-center gap-1">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-4 w-4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                    {{ $timeLabel }}
                </span>
                @if ($level)
                    <span class="ml-auto rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $levelColor }}">{{ $level }}</span>
                @endif
            @endif
        </div>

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
