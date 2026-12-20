@extends('whole.master')
@section('content')
@include('components.header')


@php
    $recipe = $recipe ?? null;
    $isEditing = $recipe !== null;
    $existingImage = ($isEditing && !empty($recipe->image_name))
        ? (\Illuminate\Support\Str::startsWith($recipe->image_name, 'http')
            ? $recipe->image_name
            : rtrim(config('services.supabase.url'), '/') . '/storage/v1/object/public/Recipes/' . $recipe->image_name)
        : null;
    $isLoggedIn = $isLoggedIn ?? (session()->has('user') && !empty(session('user.user_id')));
    $unitOptions = $unitOptions ?? [
        'grams', 'kilograms', 'ounces', 'pounds', 'milliliters', 'liters',
        'cups', 'teaspoons', 'tablespoons', 'pints', 'pieces', 'slices', 'cloves', 'pinches',
    ];

    $oldIngredients = old('ingredients', $recipe->ingredients ?? [['name' => '', 'amount' => '', 'unit' => 'grams']]);    if (!is_array($oldIngredients) || count($oldIngredients) === 0) {
        $oldIngredients = [['name' => '', 'amount' => '', 'unit' => 'grams']];
    }

    $oldInstructions = old('instructions', $recipe->instructions ?? ['']);
    if (!is_array($oldInstructions) || count($oldInstructions) === 0) {
        $oldInstructions = [''];
    }

    $oldCookingTime = old('cooking_time', $recipe->cooking_time ?? '');
    $oldServing = old('serving', $recipe->serving ?? '');
    $oldCategory = old('category', $recipe->category ?? '');

    $formatCookingTime = function ($value) {
        $value = trim((string) $value);
        if ($value === '' || !preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?$/', $value, $m)) {
            return '';
        }
        $hours = (int) $m[1];
        $mins = (int) $m[2];
        if ($hours === 0 && $mins === 0) {
            return '';
        }
        if ($hours > 0 && $mins > 0) {
            return $hours . 'h ' . $mins . 'min';
        }
        if ($hours > 0) {
            return $hours . 'h';
        }
        return $mins . 'min';
    };

    $formattedOldCookingTime = $formatCookingTime($oldCookingTime);
@endphp

<main class="mx-auto max-w-5xl px-5 py-10">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold text-green-950"> {{ $isEditing ? 'Edit your recipe' : 'Post a Recipe' }}</h1>
            <p class="mt-1 text-sm text-stone-600">{{ $isEditing ? 'Update your recipe and save the changes.' : 'Share your dish with the AyoMakan community.'}}</p>
        </div>
        <a href="/recipe"
           class="rounded-lg border border-green-900 px-4 py-2 text-sm font-medium text-green-900 transition hover:bg-green-900 hover:text-white">
            Browse recipes
        </a>
    </div>

    @if (session('success'))
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-green-200 bg-green-50 px-5 py-4 text-green-900">
            <div class="flex items-center gap-3">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-6 w-6 shrink-0 text-green-700">
                    <path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12Zm13.36-1.814a.75.75 0 1 0-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 0 0-1.06 1.06l2.25 2.25a.75.75 0 0 0 1.14-.094l3.75-5.25Z" clip-rule="evenodd" />
                </svg>
                <span class="font-medium">{{ session('success') }}</span>
            </div>
            <div class="flex items-center gap-3 text-sm">
                @if (session('published_recipe_id'))
                    <a href="/recipedetail/{{ session('published_recipe_id') }}" class="font-semibold underline hover:text-green-700">
                        View recipe
                    </a>
                @endif
                <a href="/recipe" class="rounded-lg bg-green-900 px-3 py-1.5 font-medium text-white transition hover:bg-green-800">
                    Go to feed
                </a>
            </div>
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-700">
            <p class="font-semibold">Please fix the following before publishing:</p>
            <ul class="mt-1 list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="post-recipe-form" method="POST" action="{{ $isEditing ? '/recipes/' . $recipe->recipe_id : '/post' }}" enctype="multipart/form-data" class="space-y-8" @if (!$isLoggedIn) inert @endif>
        @csrf
        @if ($isEditing) @method('PUT') @endif
        {{-- Top Section: Image on top left, Title & Description beside it --}}
        <section class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
            <div class="grid grid-cols-1 gap-6 md:grid-cols-12">
                {{-- Top-Left: Image Upload (PNG / JPG only) --}}
                <div class="md:col-span-5">
                    <label class="mb-2 block text-sm font-semibold text-green-950">
                        Recipe Photo <span class="font-normal text-stone-500">(PNG or JPG only)</span>
                    </label>

                    <div id="image-dropzone"
                         tabindex="0"
                         role="button"
                         aria-label="Upload recipe image"
                         class="group relative flex aspect-[4/3] w-full cursor-pointer flex-col items-center justify-center overflow-hidden rounded-2xl border-2 border-dashed border-stone-300 bg-[#fff8e8] text-center transition hover:border-[#e77c4f] focus:border-[#e77c4f] focus:outline-none">

                        <input id="recipe-image"
                               type="file"
                               name="image"
                               accept=".png,.jpg,.jpeg,image/png,image/jpeg"
                               class="sr-only">

                        <img id="image-preview"
                             src="{{ $existingImage ?? '' }}"
                             alt="Recipe preview"
                             class="{{ $existingImage ? '' : 'hidden' }} h-full w-full object-cover">

                        <div id="image-placeholder" class="{{ $existingImage ? 'hidden' : '' }} flex flex-col items-center px-4">
                            <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-[#fff1d6] text-[#e77c4f]">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-6 w-6">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
                                </svg>
                            </div>
                            <p class="text-sm font-semibold text-green-950">Click or drop an image</p>
                            <p class="mt-1 text-xs text-stone-500">PNG or JPG up to 5MB</p>
                        </div>

                        <div id="image-actions" class="absolute inset-x-0 bottom-0 {{ $existingImage ? 'flex' : 'hidden' }} items-center justify-between gap-2 bg-black/55 px-3 py-2 text-xs text-white">
                            <span id="image-filename" class="truncate"></span>
                            <div class="flex shrink-0 items-center gap-2">
                                <button type="button" id="change-image-btn" class="rounded-md bg-white/20 px-2.5 py-1 font-medium hover:bg-white/30">
                                    Change
                                </button>
                                <button type="button" id="remove-image-btn" class="rounded-md bg-red-500/80 px-2.5 py-1 font-medium hover:bg-red-600">
                                    Remove
                                </button>
                            </div>
                        </div>
                    </div>

                    <p id="image-client-error" class="mt-2 hidden text-sm text-red-600"></p>
                    @error('image')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Beside Image: Title & Description --}}
                <div class="flex flex-col justify-between gap-4 md:col-span-7">
                    <div>
                        <label for="recipe-title" class="mb-1.5 block text-sm font-semibold text-green-950">
                            Title <span class="text-[#dc581f]">*</span>
                        </label>
                        <input id="recipe-title"
                               type="text"
                               name="title"
                               value="{{ old('title', $recipe->title ?? '') }}"
                               required
                               placeholder="e.g. Spicy Garlic Butter Noodles"
                               class="w-full rounded-xl border border-stone-300 px-4 py-2.5 text-stone-900 placeholder:text-stone-400 focus:border-[#e77c4f] focus:outline-none focus:ring-1 focus:ring-[#e77c4f]">
                        @error('title')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex-1">
                        <label for="recipe-description" class="mb-1.5 block text-sm font-semibold text-green-950">
                            Description
                        </label>
                        <textarea id="recipe-description"
                                  name="description"
                                  rows="5"
                                  placeholder="Tell everyone what makes this recipe special..."
                                  class="h-[calc(100%-1.75rem)] min-h-[120px] w-full resize-y rounded-xl border border-stone-300 px-4 py-2.5 text-stone-900 placeholder:text-stone-400 focus:border-[#e77c4f] focus:outline-none focus:ring-1 focus:ring-[#e77c4f]">{{ old('description', $recipe->description ?? '') }}</textarea>
                        @error('description')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            {{-- 3 Meta Buttons: Cooking Time (time), Serving (int), Category (string) --}}
            <div class="mt-6 border-t border-stone-200 pt-6">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <button type="button"
                            data-meta-toggle="cooking-time"
                            class="meta-btn flex items-center justify-between rounded-2xl border border-stone-300 bg-[#fff8e8] px-4 py-3 text-left transition hover:border-[#e77c4f]">
                        <span class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-white text-[#e77c4f] shadow-xs">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-5 w-5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                </svg>
                            </span>
                            <span>
                                <span class="block text-xs font-medium uppercase tracking-wide text-stone-500">Cooking time</span>
                                <span id="badge-cooking-time" class="block text-sm font-semibold text-green-950">
                                    {{ $formattedOldCookingTime !== '' ? $formattedOldCookingTime : 'Set time' }}
                                </span>
                            </span>
                        </span>
                        <span class="text-xs font-medium text-[#e77c4f]">Edit</span>
                    </button>

                    <button type="button"
                            data-meta-toggle="serving"
                            class="meta-btn flex items-center justify-between rounded-2xl border border-stone-300 bg-[#fff8e8] px-4 py-3 text-left transition hover:border-[#e77c4f]">
                        <span class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-white text-[#e77c4f] shadow-xs">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-5 w-5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                                </svg>
                            </span>
                            <span>
                                <span class="block text-xs font-medium uppercase tracking-wide text-stone-500">Serving</span>
                                <span id="badge-serving" class="block text-sm font-semibold text-green-950">
                                    {{ $oldServing !== '' ? $oldServing . ' ' . ((int) $oldServing === 1 ? 'serving' : 'servings') : 'Set servings' }}
                                </span>
                            </span>
                        </span>
                        <span class="text-xs font-medium text-[#e77c4f]">Edit</span>
                    </button>

                    <button type="button"
                            data-meta-toggle="category"
                            class="meta-btn flex items-center justify-between rounded-2xl border border-stone-300 bg-[#fff8e8] px-4 py-3 text-left transition hover:border-[#e77c4f]">
                        <span class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-white text-[#e77c4f] shadow-xs">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-5 w-5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 0 0 9.568 3Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6Z" />
                                </svg>
                            </span>
                            <span>
                                <span class="block text-xs font-medium uppercase tracking-wide text-stone-500">Category</span>
                                <span id="badge-category" class="block text-sm font-semibold text-green-950">
                                    {{ $oldCategory !== '' ? $oldCategory : 'Set category' }}
                                </span>
                            </span>
                        </span>
                        <span class="text-xs font-medium text-[#e77c4f]">Edit</span>
                    </button>
                </div>

                {{-- Expandable Input Panels for the 3 Buttons --}}
                <div id="panel-cooking-time" class="meta-panel mt-3 hidden rounded-2xl border border-stone-200 bg-[#fffcf1] p-5">
                    <div class="flex flex-col items-center text-center">
                        <label for="cooking-time-timer-input" class="mb-2 block text-xs font-semibold uppercase tracking-wide text-stone-500">
                            Cooking time (Hour : Minute)
                        </label>
                        <input type="hidden"
                               id="input-cooking-time"
                               name="cooking_time"
                               value="{{ $oldCookingTime }}">
                        <input id="cooking-time-timer-input"
                               type="text"
                               inputmode="numeric"
                               autocomplete="off"
                               placeholder="00:00"
                               value="{{ $formattedOldCookingTime }}"
                               aria-label="Cooking time in hours and minutes"
                               class="w-52 border-b-2 border-stone-300 bg-transparent pb-1.5 text-center text-3xl font-semibold tracking-wider tabular-nums text-green-950 placeholder:text-stone-400 focus:border-[#e77c4f] focus:outline-none">
                        
                        <div class="mt-3 flex flex-wrap items-center justify-center gap-2">
                            <button type="button" data-add-minutes="15"
                                    class="rounded-full border border-stone-300 bg-white px-3 py-1 text-xs font-semibold text-stone-700 transition hover:border-[#e77c4f] hover:bg-[#fff1d6] hover:text-green-950">
                                +0:15
                            </button>
                            <button type="button" data-add-minutes="30"
                                    class="rounded-full border border-stone-300 bg-white px-3 py-1 text-xs font-semibold text-stone-700 transition hover:border-[#e77c4f] hover:bg-[#fff1d6] hover:text-green-950">
                                +0:30
                            </button>
                            <button type="button" data-add-minutes="60"
                                    class="rounded-full border border-stone-300 bg-white px-3 py-1 text-xs font-semibold text-stone-700 transition hover:border-[#e77c4f] hover:bg-[#fff1d6] hover:text-green-950">
                                +1:00
                            </button>
                            <button type="button"
                                    id="clear-cooking-time-btn"
                                    class="{{ $formattedOldCookingTime !== '' ? '' : 'hidden' }} rounded-full border border-red-200 bg-white px-3 py-1 text-xs font-semibold text-red-600 transition hover:bg-red-50">
                                Clear
                            </button>
                        </div>
                        <p id="cooking-time-client-error" class="mt-2 hidden text-sm text-red-600"></p>
                    </div>
                    @error('cooking_time')
                        <p class="mt-2 text-center text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div id="panel-serving" class="meta-panel mt-3 hidden rounded-2xl border border-stone-200 bg-[#fffcf1] p-4">
                    <label for="input-serving" class="mb-1.5 block text-sm font-medium text-green-950">
                        Serving (number of people)
                    </label>
                    <input id="input-serving"
                           type="number"
                           name="serving"
                           min="1"
                           max="1000"
                           step="1"
                           value="{{ $oldServing }}"
                           placeholder="e.g. 4"
                           class="w-full max-w-xs rounded-xl border border-stone-300 bg-white px-4 py-2 text-stone-900 placeholder:text-stone-400 focus:border-[#e77c4f] focus:outline-none focus:ring-1 focus:ring-[#e77c4f]">
                    @error('serving')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div id="panel-category" class="meta-panel mt-3 hidden rounded-2xl border border-stone-200 bg-[#fffcf1] p-4">
                    <label for="input-category" class="mb-1.5 block text-sm font-medium text-green-950">
                        Category
                    </label>
                    <input id="input-category"
                           type="text"
                           name="category"
                           value="{{ $oldCategory }}"
                           placeholder="e.g. Dinner, Dessert, Vegetarian..."
                           class="w-full max-w-md rounded-xl border border-stone-300 bg-white px-4 py-2 text-stone-900 placeholder:text-stone-400 focus:border-[#e77c4f] focus:outline-none focus:ring-1 focus:ring-[#e77c4f]">
                    <div class="mt-2.5 flex flex-wrap gap-2">
                        @foreach ($categorySuggestions as $cat)
                            <button type="button"
                                    data-category-pick="{{ $cat }}"
                                    class="rounded-full border border-stone-300 bg-white px-3 py-1 text-xs font-medium text-stone-700 transition hover:border-[#e77c4f] hover:bg-[#fff1d6] hover:text-green-950">
                                {{ $cat }}
                            </button>
                        @endforeach
                    </div>
                    @error('category')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </section>

        {{-- Ingredients List with Add & Delete + Size (number + unit dropdown) --}}
        <section class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
            <div class="mb-4 flex items-center justify-between gap-4">
                <div>
                    <h2 class="text-xl font-bold text-green-950">Ingredients</h2>
                    <p class="text-sm text-stone-500">Add each ingredient and its size (e.g. 50 grams, 2 cups, 1 teaspoons).</p>
                </div>
                <button type="button"
                        id="add-ingredient-btn"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-[#fff1d6] px-4 py-2 text-sm font-semibold text-green-950 transition hover:bg-[#e77c4f] hover:text-white">
                    <span>+ Add ingredient</span>
                </button>
            </div>

            <datalist id="ingredient-suggestions">
                @foreach ($ingredientSuggestions as $suggestion)
                    <option value="{{ $suggestion }}"></option>
                @endforeach
            </datalist>

            <div id="ingredients-list" class="space-y-3">
                @foreach ($oldIngredients as $idx => $item)
                    @php
                        $selectedUnit = $item['unit'] ?? 'grams';
                    @endphp
                    <div class="ingredient-row flex flex-col gap-3 rounded-2xl border border-stone-200 bg-[#fffcf1] p-3 sm:flex-row sm:items-center">
                        <div class="flex-1">
                            <input type="text"
                                   name="ingredients[{{ $idx }}][name]"
                                   value="{{ $item['name'] ?? '' }}"
                                   list="ingredient-suggestions"
                                   required
                                   placeholder="Ingredient name (e.g. Chicken breast)"
                                   class="ingredient-name-input w-full rounded-xl border border-stone-300 bg-white px-4 py-2 text-sm text-stone-900 placeholder:text-stone-400 focus:border-[#e77c4f] focus:outline-none focus:ring-1 focus:ring-[#e77c4f]">
                        </div>

                        <div class="flex items-center gap-2 sm:w-72">
                            <div class="flex flex-1 items-center gap-1.5">
                                <input type="number"
                                       name="ingredients[{{ $idx }}][amount]"
                                       value="{{ $item['amount'] ?? '' }}"
                                       min="0.1"
                                       step="any"
                                       required
                                       placeholder="50"
                                       class="ingredient-amount-input w-24 rounded-xl border border-stone-300 bg-white px-3 py-2 text-sm text-stone-900 placeholder:text-stone-400 focus:border-[#e77c4f] focus:outline-none focus:ring-1 focus:ring-[#e77c4f]">
                                <select name="ingredients[{{ $idx }}][unit]"
                                        required
                                        aria-label="Ingredient unit"
                                        class="ingredient-unit-select flex-1 rounded-xl border border-stone-300 bg-white px-2.5 py-2 text-sm text-stone-900 focus:border-[#e77c4f] focus:outline-none focus:ring-1 focus:ring-[#e77c4f]">
                                    @foreach ($unitOptions as $unitOpt)
                                        <option value="{{ $unitOpt }}" {{ $selectedUnit === $unitOpt ? 'selected' : '' }}>
                                            {{ $unitOpt }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <button type="button"
                                    class="delete-ingredient-btn flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-stone-300 bg-white text-stone-500 transition hover:border-red-300 hover:bg-red-50 hover:text-red-600"
                                    aria-label="Delete ingredient"
                                    title="Delete ingredient">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-4 w-4">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                </svg>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>

            <p id="ingredients-empty-msg" class="hidden rounded-xl bg-[#fff8e8] px-4 py-3 text-sm text-stone-600">
                No ingredients yet. Click <strong>+ Add ingredient</strong> to add one.
            </p>
        </section>

        {{-- Recipe Instructions List with Add Instruction Button Below --}}
        <section class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
            <div class="mb-4">
                <h2 class="text-xl font-bold text-green-950">Recipe Instructions</h2>
                <p class="text-sm text-stone-500">Write out the steps in order.</p>
            </div>

            <div id="instructions-list" class="space-y-3">
                @foreach ($oldInstructions as $stepIdx => $stepText)
                    <div class="instruction-row flex items-start gap-3 rounded-2xl border border-stone-200 bg-[#fffcf1] p-3">
                        <span class="step-badge mt-1 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-green-900 text-xs font-bold text-white">
                            {{ $stepIdx + 1 }}
                        </span>
                        <textarea name="instructions[]"
                                  rows="2"
                                  required
                                  placeholder="Describe step {{ $stepIdx + 1 }}..."
                                  class="instruction-textarea flex-1 resize-y rounded-xl border border-stone-300 bg-white px-4 py-2 text-sm text-stone-900 placeholder:text-stone-400 focus:border-[#e77c4f] focus:outline-none focus:ring-1 focus:ring-[#e77c4f]">{{ $stepText }}</textarea>
                        <button type="button"
                                class="delete-instruction-btn mt-1 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-stone-300 bg-white text-stone-500 transition hover:border-red-300 hover:bg-red-50 hover:text-red-600"
                                aria-label="Delete instruction"
                                title="Delete instruction">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-4 w-4">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                @endforeach
            </div>

            <div class="mt-4">
                <button type="button"
                        id="add-instruction-btn"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-[#fff1d6] px-4 py-2 text-sm font-semibold text-green-950 transition hover:bg-[#e77c4f] hover:text-white">
                    <span>+ Add instruction</span>
                </button>
            </div>
        </section>

        {{-- Publish Button --}}
        <div class="flex items-center justify-end gap-4">
            <a href="/" class="rounded-xl border border-stone-300 bg-white px-6 py-3 text-sm font-semibold text-stone-700 transition hover:bg-stone-100">
                Cancel
            </a>
            <button type="submit"
                    id="publish-btn"
                    class="rounded-xl bg-[#e77c4f] px-8 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#dc581f] disabled:cursor-not-allowed disabled:opacity-60">
                {{ $isEditing ? 'Save changes' : 'Publish' }}
            </button>
        </div>
    </form>
</main>

@if (!$isLoggedIn)
    <div id="auth-required-modal"
         role="dialog"
         aria-modal="true"
         aria-labelledby="auth-modal-title"
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4 backdrop-blur-xs">
        <div class="w-full max-w-md rounded-3xl border border-stone-200 bg-white p-8 text-center shadow-xl">
            <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-[#fff1d6] text-[#e77c4f]">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-7 w-7">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                </svg>
            </div>
            <h2 id="auth-modal-title" class="text-2xl font-bold text-green-950">Account Required</h2>
            <p class="mt-2 text-sm text-stone-600">
                You need to make an account first before posting a recipe. Please log in to your account to continue.
            </p>
            <div class="mt-6 flex flex-col gap-3">
                <a href="/login"
                   class="inline-flex w-full items-center justify-center rounded-xl bg-green-900 px-6 py-3 text-sm font-semibold text-white transition hover:bg-green-800">
                    Go to Login
                </a>
                <a href="/register"
                   class="inline-flex w-full items-center justify-center rounded-xl border border-stone-300 bg-white px-6 py-2.5 text-sm font-semibold text-stone-700 transition hover:bg-stone-50">
                    Create an Account
                </a>
            </div>
        </div>
    </div>
@endif

<script>
    (function () {
        // --- 1. Image Upload (PNG / JPG only) ---
        var dropzone = document.getElementById('image-dropzone');
        var fileInput = document.getElementById('recipe-image');
        var preview = document.getElementById('image-preview');
        var placeholder = document.getElementById('image-placeholder');
        var actionsBar = document.getElementById('image-actions');
        var filenameLabel = document.getElementById('image-filename');
        var changeBtn = document.getElementById('change-image-btn');
        var removeBtn = document.getElementById('remove-image-btn');
        var clientError = document.getElementById('image-client-error');
        var currentObjectUrl = null;

        function isValidImageFile(file) {
            if (!file) return false;
            var allowedTypes = ['image/png', 'image/jpeg'];
            var extMatch = /\.(png|jpe?g)$/i.test(file.name || '');
            return allowedTypes.indexOf(file.type) !== -1 || (file.type === '' && extMatch);
        }

        function showImagePreview(file) {
            if (currentObjectUrl) {
                URL.revokeObjectURL(currentObjectUrl);
            }
            currentObjectUrl = URL.createObjectURL(file);
            preview.src = currentObjectUrl;
            preview.classList.remove('hidden');
            placeholder.classList.add('hidden');
            actionsBar.classList.remove('hidden');
            actionsBar.classList.add('flex');
            filenameLabel.textContent = file.name;
            clientError.classList.add('hidden');
            clientError.textContent = '';
        }

        function clearImage() {
            if (currentObjectUrl) {
                URL.revokeObjectURL(currentObjectUrl);
                currentObjectUrl = null;
            }
            fileInput.value = '';
            preview.src = '';
            preview.classList.add('hidden');
            placeholder.classList.remove('hidden');
            actionsBar.classList.add('hidden');
            actionsBar.classList.remove('flex');
            filenameLabel.textContent = '';
        }

        function handleFile(file) {
            if (!file) return;
            if (!isValidImageFile(file)) {
                clearImage();
                clientError.textContent = 'Only PNG and JPG image files are allowed.';
                clientError.classList.remove('hidden');
                return;
            }
            showImagePreview(file);
        }

        dropzone.addEventListener('click', function (e) {
            if (e.target.closest('#remove-image-btn') || e.target.closest('#change-image-btn')) return;
            fileInput.click();
        });

        dropzone.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                fileInput.click();
            }
        });

        changeBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            fileInput.click();
        });

        removeBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            clearImage();
        });

        fileInput.addEventListener('change', function () {
            if (this.files && this.files[0]) {
                handleFile(this.files[0]);
            }
        });

        dropzone.addEventListener('dragover', function (e) {
            e.preventDefault();
            dropzone.classList.add('border-[#e77c4f]', 'bg-[#fff1d6]');
        });

        dropzone.addEventListener('dragleave', function () {
            dropzone.classList.remove('border-[#e77c4f]', 'bg-[#fff1d6]');
        });

        dropzone.addEventListener('drop', function (e) {
            e.preventDefault();
            dropzone.classList.remove('border-[#e77c4f]', 'bg-[#fff1d6]');
            if (e.dataTransfer.files && e.dataTransfer.files[0]) {
                var dt = new DataTransfer();
                dt.items.add(e.dataTransfer.files[0]);
                fileInput.files = dt.files;
                handleFile(e.dataTransfer.files[0]);
            }
        });

        // --- 2. Meta Buttons: Cooking Time, Serving, Category ---
        var metaButtons = document.querySelectorAll('[data-meta-toggle]');
        var metaPanels = {
            'cooking-time': document.getElementById('panel-cooking-time'),
            'serving': document.getElementById('panel-serving'),
            'category': document.getElementById('panel-category')
        };

        var timeInput = document.getElementById('input-cooking-time');
        var timerInput = document.getElementById('cooking-time-timer-input');
        var clearTimeBtn = document.getElementById('clear-cooking-time-btn');
        var timeClientError = document.getElementById('cooking-time-client-error');
        var servingInput = document.getElementById('input-serving');
        var categoryInput = document.getElementById('input-category');

        var timeBadge = document.getElementById('badge-cooking-time');
        var servingBadge = document.getElementById('badge-serving');
        var categoryBadge = document.getElementById('badge-category');

        // 4-digit right-to-left timer buffer (HHMM), e.g. '1005' -> '10:05'
        var timerDigits = (function () {
            var m = String(timeInput.value || '').trim().match(/^(\d{1,2}):(\d{2})(?::\d{2})?$/);
            if (!m) return '0000';
            return String(parseInt(m[1], 10)).padStart(2, '0') + m[2];
        })();

        function pad2(n) {
            return String(n).padStart(2, '0');
        }

        function digitsToHHMM(digits) {
            var d = String(digits || '0000').replace(/\D/g, '').slice(-4).padStart(4, '0');
            return d.slice(0, 2) + ':' + d.slice(2, 4);
        }

        function normalizeDigits(digits) {
            var d = String(digits || '0000').replace(/\D/g, '').slice(-4).padStart(4, '0');
            var h = parseInt(d.slice(0, 2), 10);
            var m = parseInt(d.slice(2, 4), 10);
            var totalMins = h * 60 + m;
            if (totalMins <= 0) return '0000';
            if (totalMins > 23 * 60 + 59) totalMins = 23 * 60 + 59;
            return pad2(Math.floor(totalMins / 60)) + pad2(totalMins % 60);
        }

        function formatCookingTime(val) {
            if (!val) return '';
            var match = String(val).trim().match(/^(\d{1,2}):(\d{2})(?::\d{2})?$/);
            if (!match) return '';
            var hours = parseInt(match[1], 10);
            var mins = parseInt(match[2], 10);
            if (hours === 0 && mins === 0) return '';
            if (hours > 0 && mins > 0) return hours + 'h ' + mins + 'min';
            if (hours > 0) return hours + 'h';
            return mins + 'min';
        }

        function syncCookingTimeState(isEditing) {
            var hasValue = timerDigits !== '0000';
            var hhmm = hasValue ? digitsToHHMM(timerDigits) : '';

            // When editing, keep normalized value in hidden input only if valid < 24h & < 60m; otherwise normalize on blur
            if (!isEditing && hasValue) {
                timerDigits = normalizeDigits(timerDigits);
                hhmm = timerDigits !== '0000' ? digitsToHHMM(timerDigits) : '';
                hasValue = timerDigits !== '0000';
            }

            var formatted = hasValue ? formatCookingTime(digitsToHHMM(normalizeDigits(timerDigits))) : '';
            timeInput.value = hhmm ? digitsToHHMM(normalizeDigits(timerDigits)) : '';
            timeBadge.textContent = formatted || 'Set time';
            clearTimeBtn.classList.toggle('hidden', !hasValue);

            if (isEditing) {
                timerInput.value = digitsToHHMM(timerDigits);
                timerInput.classList.toggle('text-stone-400', !hasValue);
                timerInput.classList.toggle('text-green-950', hasValue);
            } else {
                timerInput.value = formatted;
                timerInput.classList.remove('text-stone-400');
                timerInput.classList.add('text-green-950');
            }

            if (hasValue && timeClientError) {
                timeClientError.classList.add('hidden');
                timeClientError.textContent = '';
            }
        }

        function openMetaPanel(key, forceOpen) {
            Object.keys(metaPanels).forEach(function (k) {
                var isTarget = k === key;
                var panel = metaPanels[k];
                var btn = document.querySelector('[data-meta-toggle="' + k + '"]');
                var willShow = isTarget && (forceOpen || panel.classList.contains('hidden'));

                panel.classList.toggle('hidden', !willShow);
                btn.classList.toggle('border-[#e77c4f]', willShow);
                btn.classList.toggle('bg-[#fff1d6]', willShow);
                btn.classList.toggle('bg-[#fff8e8]', !willShow);

                if (willShow) {
                    var input = k === 'cooking-time' ? timerInput : panel.querySelector('input');
                    if (input) input.focus();
                }
            });
        }

        metaButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                openMetaPanel(btn.getAttribute('data-meta-toggle'), false);
            });
        });

        timerInput.addEventListener('focus', function () {
            syncCookingTimeState(true);
            var end = this.value.length;
            this.setSelectionRange(end, end);
        });

        timerInput.addEventListener('click', function () {
            var end = this.value.length;
            this.setSelectionRange(end, end);
        });

        timerInput.addEventListener('keydown', function (e) {
            if (e.metaKey || e.ctrlKey || e.altKey) return;

            if (/^[0-9]$/.test(e.key)) {
                e.preventDefault();
                timerDigits = (timerDigits.slice(1) + e.key).slice(-4);
                syncCookingTimeState(true);
                return;
            }

            if (e.key === 'Backspace') {
                e.preventDefault();
                timerDigits = '0' + timerDigits.slice(0, 3);
                syncCookingTimeState(true);
                return;
            }

            if (e.key === 'Delete' || e.key === 'Escape') {
                e.preventDefault();
                timerDigits = '0000';
                syncCookingTimeState(true);
                if (e.key === 'Escape') timerInput.blur();
                return;
            }

            if (e.key === 'Enter') {
                e.preventDefault();
                timerInput.blur();
                return;
            }

            if (e.key === ':' || e.key === 'ArrowLeft' || e.key === 'ArrowRight' || e.key === 'Home' || e.key === 'End') {
                if (e.key === ':') e.preventDefault();
                return;
            }

            if (e.key !== 'Tab') {
                e.preventDefault();
            }
        });

        timerInput.addEventListener('paste', function (e) {
            e.preventDefault();
            var text = (e.clipboardData || window.clipboardData).getData('text') || '';
            var colonMatch = text.trim().match(/^(\d{1,2})\s*:\s*(\d{1,2})$/);
            if (colonMatch) {
                timerDigits = pad2(parseInt(colonMatch[1], 10)) + pad2(parseInt(colonMatch[2], 10));
            } else {
                var onlyDigits = text.replace(/\D/g, '').slice(-4).padStart(4, '0');
                timerDigits = onlyDigits;
            }
            timerDigits = normalizeDigits(timerDigits);
            syncCookingTimeState(true);
        });

        timerInput.addEventListener('input', function () {
            if (document.activeElement !== timerInput) return;
            var raw = this.value.replace(/\D/g, '');
            timerDigits = raw ? raw.slice(-4).padStart(4, '0') : '0000';
            syncCookingTimeState(true);
            var end = this.value.length;
            this.setSelectionRange(end, end);
        });

        timerInput.addEventListener('blur', function () {
            syncCookingTimeState(false);
        });

        document.querySelectorAll('[data-add-minutes]').forEach(function (btn) {
            btn.addEventListener('mousedown', function (e) {
                e.preventDefault();
            });
            btn.addEventListener('click', function () {
                var add = parseInt(btn.getAttribute('data-add-minutes'), 10) || 0;
                var norm = normalizeDigits(timerDigits);
                var total = parseInt(norm.slice(0, 2), 10) * 60 + parseInt(norm.slice(2, 4), 10) + add;
                if (total > 23 * 60 + 59) total = 23 * 60 + 59;
                timerDigits = pad2(Math.floor(total / 60)) + pad2(total % 60);
                syncCookingTimeState(document.activeElement === timerInput);
            });
        });

        clearTimeBtn.addEventListener('mousedown', function (e) {
            e.preventDefault();
        });

        clearTimeBtn.addEventListener('click', function () {
            timerDigits = '0000';
            syncCookingTimeState(document.activeElement === timerInput);
        });

        servingInput.addEventListener('input', function () {
            var n = parseInt(this.value, 10);
            servingBadge.textContent = n > 0 ? (n + (n === 1 ? ' serving' : ' servings')) : 'Set servings';
        });

        categoryInput.addEventListener('input', function () {
            var v = this.value.trim();
            categoryBadge.textContent = v !== '' ? v : 'Set category';
        });

        document.querySelectorAll('[data-category-pick]').forEach(function (chip) {
            chip.addEventListener('click', function () {
                categoryInput.value = chip.getAttribute('data-category-pick');
                categoryBadge.textContent = categoryInput.value;
            });
        });

        // --- 3. Dynamic Ingredients List ---
        var ingredientsList = document.getElementById('ingredients-list');
        var addIngredientBtn = document.getElementById('add-ingredient-btn');
        var ingredientsEmptyMsg = document.getElementById('ingredients-empty-msg');
        var unitOptions = @json($unitOptions);

        function reindexIngredients() {
            var rows = ingredientsList.querySelectorAll('.ingredient-row');
            rows.forEach(function (row, idx) {
                var nameInput = row.querySelector('.ingredient-name-input');
                var amountInput = row.querySelector('.ingredient-amount-input');
                var unitSelect = row.querySelector('.ingredient-unit-select');
                nameInput.name = 'ingredients[' + idx + '][name]';
                amountInput.name = 'ingredients[' + idx + '][amount]';
                unitSelect.name = 'ingredients[' + idx + '][unit]';
            });
            ingredientsEmptyMsg.classList.toggle('hidden', rows.length > 0);
        }

        function createIngredientRow() {
            var idx = ingredientsList.querySelectorAll('.ingredient-row').length;
            var row = document.createElement('div');
            row.className = 'ingredient-row flex flex-col gap-3 rounded-2xl border border-stone-200 bg-[#fffcf1] p-3 sm:flex-row sm:items-center';

            var unitOptionsHtml = unitOptions.map(function (u) {
                return '<option value="' + u + '"' + (u === 'grams' ? ' selected' : '') + '>' + u + '</option>';
            }).join('');

            row.innerHTML =
                '<div class="flex-1">' +
                    '<input type="text" name="ingredients[' + idx + '][name]" list="ingredient-suggestions" required ' +
                        'placeholder="Ingredient name (e.g. Chicken breast)" ' +
                        'class="ingredient-name-input w-full rounded-xl border border-stone-300 bg-white px-4 py-2 text-sm text-stone-900 placeholder:text-stone-400 focus:border-[#e77c4f] focus:outline-none focus:ring-1 focus:ring-[#e77c4f]">' +
                '</div>' +
                '<div class="flex items-center gap-2 sm:w-72">' +
                    '<div class="flex flex-1 items-center gap-1.5">' +
                        '<input type="number" name="ingredients[' + idx + '][amount]" min="0.1" step="any" required placeholder="50" ' +
                            'class="ingredient-amount-input w-24 rounded-xl border border-stone-300 bg-white px-3 py-2 text-sm text-stone-900 placeholder:text-stone-400 focus:border-[#e77c4f] focus:outline-none focus:ring-1 focus:ring-[#e77c4f]">' +
                        '<select name="ingredients[' + idx + '][unit]" required aria-label="Ingredient unit" ' +
                            'class="ingredient-unit-select flex-1 rounded-xl border border-stone-300 bg-white px-2.5 py-2 text-sm text-stone-900 focus:border-[#e77c4f] focus:outline-none focus:ring-1 focus:ring-[#e77c4f]">' +
                            unitOptionsHtml +
                        '</select>' +
                    '</div>' +
                    '<button type="button" class="delete-ingredient-btn flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-stone-300 bg-white text-stone-500 transition hover:border-red-300 hover:bg-red-50 hover:text-red-600" aria-label="Delete ingredient" title="Delete ingredient">' +
                        '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-4 w-4">' +
                            '<path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />' +
                        '</svg>' +
                    '</button>' +
                '</div>';
            return row;
        }

        addIngredientBtn.addEventListener('click', function () {
            var row = createIngredientRow();
            ingredientsList.appendChild(row);
            reindexIngredients();
            row.querySelector('.ingredient-name-input').focus();
        });

        ingredientsList.addEventListener('click', function (e) {
            var btn = e.target.closest('.delete-ingredient-btn');
            if (!btn) return;
            var row = btn.closest('.ingredient-row');
            if (row) {
                row.remove();
                reindexIngredients();
            }
        });

        // --- 4. Dynamic Instructions List ---
        var instructionsList = document.getElementById('instructions-list');
        var addInstructionBtn = document.getElementById('add-instruction-btn');

        function reindexInstructions() {
            var rows = instructionsList.querySelectorAll('.instruction-row');
            rows.forEach(function (row, idx) {
                var badge = row.querySelector('.step-badge');
                var textarea = row.querySelector('.instruction-textarea');
                var delBtn = row.querySelector('.delete-instruction-btn');
                badge.textContent = String(idx + 1);
                textarea.placeholder = 'Describe step ' + (idx + 1) + '...';
                delBtn.disabled = rows.length <= 1;
                delBtn.classList.toggle('opacity-40', rows.length <= 1);
                delBtn.classList.toggle('cursor-not-allowed', rows.length <= 1);
            });
        }

        function createInstructionRow() {
            var idx = instructionsList.querySelectorAll('.instruction-row').length;
            var row = document.createElement('div');
            row.className = 'instruction-row flex items-start gap-3 rounded-2xl border border-stone-200 bg-[#fffcf1] p-3';
            row.innerHTML =
                '<span class="step-badge mt-1 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-green-900 text-xs font-bold text-white">' + (idx + 1) + '</span>' +
                '<textarea name="instructions[]" rows="2" required placeholder="Describe step ' + (idx + 1) + '..." ' +
                    'class="instruction-textarea flex-1 resize-y rounded-xl border border-stone-300 bg-white px-4 py-2 text-sm text-stone-900 placeholder:text-stone-400 focus:border-[#e77c4f] focus:outline-none focus:ring-1 focus:ring-[#e77c4f]"></textarea>' +
                '<button type="button" class="delete-instruction-btn mt-1 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-stone-300 bg-white text-stone-500 transition hover:border-red-300 hover:bg-red-50 hover:text-red-600" aria-label="Delete instruction" title="Delete instruction">' +
                    '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-4 w-4">' +
                        '<path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />' +
                    '</svg>' +
                '</button>';
            return row;
        }

        addInstructionBtn.addEventListener('click', function () {
            var row = createInstructionRow();
            instructionsList.appendChild(row);
            reindexInstructions();
            row.querySelector('.instruction-textarea').focus();
        });

        instructionsList.addEventListener('click', function (e) {
            var btn = e.target.closest('.delete-instruction-btn');
            if (!btn || btn.disabled) return;
            var row = btn.closest('.instruction-row');
            if (row && instructionsList.querySelectorAll('.instruction-row').length > 1) {
                row.remove();
                reindexInstructions();
            }
        });

        reindexInstructions();

        // --- 5. Form submit feedback ---
        var form = document.getElementById('post-recipe-form');
        var publishBtn = document.getElementById('publish-btn');
        form.addEventListener('submit', function (e) {
            syncCookingTimeState(false);
            if (!timeInput.value) {
                e.preventDefault();
                openMetaPanel('cooking-time', true);
                if (timeClientError) {
                    timeClientError.textContent = 'Please set the cooking time (e.g. 00:30 or 10:05).';
                    timeClientError.classList.remove('hidden');
                }
                return;
            }
            if (ingredientsList.querySelectorAll('.ingredient-row').length === 0) {
                e.preventDefault();
                var row = createIngredientRow();
                ingredientsList.appendChild(row);
                reindexIngredients();
                row.querySelector('.ingredient-name-input').focus();
                return;
            }
            publishBtn.disabled = true;
            publishBtn.textContent = 'Publishing...';
        });
    })();
</script>
@include('components.footer')
@endsection