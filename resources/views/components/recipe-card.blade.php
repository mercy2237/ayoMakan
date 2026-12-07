@props(['recipe'])

@php
    $img = \Illuminate\Support\Str::startsWith($recipe->image_name ?? '', 'http')
        ? $recipe->image_name
        : 'https://dwndiwnhfkrmrqgkwdlo.supabase.co/storage/v1/object/public/Recipes/' . ($recipe->image_name ?? '');
@endphp

<a href="/recipedetail/{{ $recipe->recipe_id }}" class="recipe-card">
    <img src="{{ $img }}" alt="{{ $recipe->title }}">
    <div class="recipe-card-body">
        <h3>{{ $recipe->title }}</h3>
        @if (!empty($recipe->like_count))
            <p class="recipe-card-meta"> {{ $recipe->like_count}} likes</p>
        @endif
        @if (!empty($recipe->description))
            <p class="recipe-card-desc">{{ \Illuminate\Support\Str::limit($recipe->description, 80) }}</p>
        @endif
    </div>
</a>

@once
<style>
    .recipe-card {
        display: block;
        text-decoration: none;
        color: inherit;
        background: #fff;
        border: 1px solid #e5e5e5;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 2px 6px rgba(0,0,0,0.06);
        transition: transform .15s, box-shadow .15s;
    }
    .recipe-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 6px 14px rgba(0,0,0,0.12);
    }
    .recipe-card img {
        width: 100%;
        height: 180px;
        object-fit: cover;
        display: block;
    }
    .recipe-card-body { padding: 12px 16px 16px; }
    .recipe-card-body h3 { margin: 0 0 6px; font-size: 1.1rem; }
    .recipe-card-meta { margin: 0 0 6px; color: #777; font-size: .85rem; }
    .recipe-card-desc { margin: 0; color: #555; font-size: .9rem; }
</style>
@endonce