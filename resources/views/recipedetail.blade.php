@extends('whole.master')
@section('content')
@include('components.header')

@php
    $img = \Illuminate\Support\Str::startsWith($recipe->image_name ?? '', 'http')
        ? $recipe->image_name
        : config('services.supabase.url') . '/storage/v1/object/public/Recipes/' . ($recipe->image_name ?? '');

    $pic = fn($p) => $p ? config('services.supabase.url') . '/storage/v1/object/public/UserProfile/' . $p : null;
    $me = session('user');
    $base = max((int) ($recipe->serving ?: 1), 1);
    $ownedCount = $ingredients->where('owned', true)->count();
    
@endphp

<main class="mx-auto max-w-6xl px-5 py-8">

    {{-- breadcrumb --}}
    <nav class="mb-6 flex items-center gap-2 text-xs text-stone-500">
        <a href="/recipe" class="hover:text-[#e77c4f]">← Recipe feed</a>
        <span>/</span><span class="text-stone-700">{{ $recipe->title }}</span>
    </nav>

    {{-- HERO --}}
    <section class="grid gap-10 md:grid-cols-2">
        <img src="{{ $img }}" alt="{{ $recipe->title }}"
             class="aspect-[4/3] w-full rounded-3xl object-cover shadow-sm">

        <div>
            @if ($recipe->category)
                <span class="inline-block rounded-full bg-[#e6eddc] px-3 py-1 text-xs font-medium text-green-900">
                    {{ $recipe->category }}
                </span>
            @endif

            <h1 class="mt-4 text-4xl font-bold leading-tight text-green-950 md:text-5xl">{{ $recipe->title }}</h1>

            @if ($recipe->description)
                <p class="mt-4 text-stone-600">{{ $recipe->description }}</p>
            @endif

            <p class="mt-5 text-sm font-semibold text-green-950">
                Shared by {{ $recipe->username ?? ($recipe->role === 'Admin' ? 'Admin' : 'AyoMakan') }}
            </p>
            @if ($recipe->created_at)
                <p class="text-xs text-stone-500">Posted {{ \Carbon\Carbon::parse($recipe->created_at)->diffForHumans() }}</p>
            @endif

            <div class="mt-6 grid grid-cols-3 gap-4">
                <div>
                    <p class="text-2xl font-bold text-green-950">{{ $timeLabel }}</p>
                    <p class="text-xs text-stone-500">Total time</p>
                </div>
                <div>
                    <p class="text-2xl font-bold text-green-950">{{ $difficulty }}</p>
                    <p class="text-xs text-stone-500">Difficulty</p>
                </div>
                <div>
                    <p class="text-2xl font-bold text-green-950">{{ $recipe->serving ? $recipe->serving . ' ' . ($recipe->serving == 1 ? 'person' : 'people') : '—' }}</p>
                    <p class="text-xs text-stone-500">Servings</p>
                </div>
            </div>

            {{-- like / save (handled by recipe-actions.js) --}}
            <div class="mt-6 flex flex-wrap gap-3">
                <button type="button" data-url="/recipes/{{ $recipe->recipe_id }}/like" data-action="like"
                        class="flex items-center gap-2 rounded-xl bg-[#fbe4dc] px-5 py-2.5 text-sm font-semibold text-[#dc581f]">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"
                         class="h-5 w-5 {{ $liked ? 'fill-current' : 'fill-none' }}">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                    </svg>
                    <span class="action-label" data-on="Liked" data-off="Like">{{ $liked ? 'Liked' : 'Like' }}</span>
                    <span>·</span>
                    <span class="like-count">{{ $recipe->like_count ?? 0 }}</span>
                </button>

                <button type="button" data-url="/recipes/{{ $recipe->recipe_id }}/save" data-action="save"
                        class="flex items-center gap-2 rounded-xl bg-green-950 px-5 py-2.5 text-sm font-semibold text-white">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"
                         class="h-5 w-5 {{ $saved ? 'fill-current' : 'fill-none' }}">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M17.593 3.322c1.1.128 1.907 1.077 1.907 2.185V21L12 17.25 4.5 21V5.507c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0 1 11.186 0Z" />
                    </svg>
                    <span class="action-label" data-on="Saved recipe" data-off="Save recipe">{{ $saved ? 'Saved recipe' : 'Save recipe' }}</span>
                </button>
            </div>
        </div>
    </section>

    <hr class="my-10 border-stone-200">

    {{-- ingredients + steps --}}
    <section class="grid gap-10 lg:grid-cols-[22rem_1fr]">

        {{-- ingredients --}}
        <aside class="h-fit rounded-3xl bg-[#e9eedf] p-6">
            <h2 class="text-2xl font-bold text-green-950">Ingredients ♥︎</h2>

            <div class="mt-3 flex items-center justify-between">
                <span id="servings-caption" class="text-[11px] font-semibold uppercase tracking-wide text-stone-500">
                    For {{ $base }} servings
                </span>
                <div class="flex items-center rounded-lg bg-white">
                    <button type="button" id="serv-minus" class="px-3 py-1.5 text-lg">−</button>
                    <span id="serv-value" class="w-8 text-center text-sm font-semibold">{{ $base }}</span>
                    <button type="button" id="serv-plus" class="px-3 py-1.5 text-lg">+</button>
                </div>
            </div>

            <div class="mt-4 rounded-xl bg-white px-4 py-3 text-sm font-semibold text-green-950">
                ✓ You have <span id="have-count">{{ $ownedCount }}</span> of {{ $ingredients->count() }} ingredients
            </div>
            @if ($have->isEmpty())
                <p class="mt-2 text-xs text-stone-500">
                    Tick what you already have, or pick ingredients on the
                    <a href="/#kitchen" class="text-[#e77c4f] underline">home page</a>.
                </p>
            @endif

            <ul class="mt-3">
                @foreach ($ingredients as $ing)
                    <li class="ing-row flex cursor-pointer select-none items-center gap-3 border-b border-green-900/10 py-3 last:border-0"
                        data-owned="{{ $ing['owned'] ? 1 : 0 }}">
                        <span class="ing-box grid h-5 w-5 shrink-0 place-items-center rounded border text-xs"></span>
                        <span class="ing-label flex-1 text-sm text-green-950">
                            @if ($ing['amount'])
                                <span class="amt" data-base="{{ $ing['amount'] }}">{{ $ing['amount'] }}</span>
                            @endif
                            {{ $ing['text'] }}
                        </span>
                        <span class="need-tag text-xs font-semibold text-[#dc581f]">Need</span>
                    </li>
                @endforeach
            </ul>
        </aside>

        {{-- the steps --}}
        <div>
            <h2 class="text-2xl font-bold text-green-950">Let's get cooking! ★</h2>
            <ol class="mt-6 space-y-6">
                @foreach ($steps as $i => $step)
                    <li class="flex gap-4">
                        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-[#e9eedf] text-xs font-bold text-green-950">
                            {{ $i + 1 }}
                        </span>
                        <p class="pt-0.5 text-stone-700">{{ $step }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- commentzz --}}
    <section id="comments" class="mt-16">
        <div class="flex items-baseline gap-3">
            <h2 class="text-2xl font-bold text-green-950">Around the table</h2>
            <span class="text-xs text-stone-500">{{ $comments->count() }} {{ $comments->count() === 1 ? 'comment' : 'comments' }}</span>
        </div>

        @if (session('success'))
            <p class="mt-3 rounded-xl bg-green-100 px-4 py-2 text-sm text-green-900">{{ session('success') }}</p>
        @endif

        @error('reply')
            <p class="mt-3 rounded-xl bg-red-50 px-4 py-2 text-sm text-red-700">{{ $message }}</p>
        @enderror

        @if ($me)
            <form method="POST" action="/recipes/{{ $recipe->recipe_id }}/comments"
                  class="mt-4 flex items-center gap-3 rounded-2xl border border-stone-200 bg-white p-3">
                @csrf
                <div class="h-9 w-9 shrink-0 overflow-hidden rounded-full bg-stone-200">
                    @if ($pic($me['profile_pic'] ?? null))
                        <img src="{{ $pic($me['profile_pic']) }}" class="h-full w-full object-cover" alt="">
                    @endif
                </div>
                <input type="text" name="content" required maxlength="1000" placeholder="Tried it? Share your twist..."
                       class="flex-1 bg-transparent text-sm outline-none">
                <button type="submit" class="rounded-xl bg-[#e77c4f] px-5 py-2 text-sm font-semibold text-white hover:bg-[#dc581f]">
                    Post comment
                </button>
            </form>
            @error('content')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        @else
            <p class="mt-4 rounded-2xl border border-stone-200 bg-white p-4 text-sm text-stone-600">
                <a href="/login" class="font-semibold text-green-900 underline">Log in</a> to leave a comment.
            </p>
        @endif

        <div class="mt-6 space-y-5">
            @forelse ($comments as $c)
                @php
                    $isMine = $me && (string) $c->user_id === (string) $me['user_id'];
                    $thread = $replies->where('comment_id', $c->comment_id);
                @endphp

                <div class="flex gap-3" id="comment-{{ $c->comment_id }}">
                    <div class="h-9 w-9 shrink-0 overflow-hidden rounded-full bg-stone-200">
                        @if ($pic($c->profile_pic))
                            <img src="{{ $pic($c->profile_pic) }}" class="h-full w-full object-cover" alt="">
                        @endif
                    </div>

                    <div class="flex-1" data-comment>
                        <p class="text-sm font-semibold text-green-950">
                            {{ $c->username }}
                            <span class="ml-2 text-xs font-normal text-stone-500">{{ \Carbon\Carbon::parse($c->created_at)->diffForHumans() }}</span>
                        </p>

                        <p class="comment-text text-sm text-stone-700">{{ $c->text }}</p>

                        {{-- one line --}}
                        @if ($me)
                            <div class="comment-actions mt-1 flex items-center gap-3 text-xs">
                                <button type="button" class="reply-toggle-btn text-stone-500 hover:text-[#e77c4f]">Reply</button>

                                @if ($isMine)
                                    <button type="button" class="edit-comment-btn text-stone-500 hover:text-[#e77c4f]">Edit</button>

                                    <form method="POST" action="/comments/{{ $c->comment_id }}"
                                        onsubmit="return confirm('Delete this comment?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-stone-500 hover:text-red-600">Delete</button>
                                    </form>
                                @endif
                            </div>
                        @endif

                        {{-- edit --}}
                        @if ($isMine)
                            <form method="POST" action="/comments/{{ $c->comment_id }}" class="edit-comment-form mt-2 hidden">
                                @csrf
                                @method('PUT')
                                <textarea name="content" rows="2" required maxlength="1000"
                                        class="w-full rounded-xl border border-stone-300 bg-white px-3 py-2 text-sm focus:border-[#e77c4f] focus:outline-none focus:ring-1 focus:ring-[#e77c4f]">{{ $c->text }}</textarea>
                                <div class="mt-2 flex gap-2">
                                    <button type="submit" class="rounded-lg bg-[#e77c4f] px-4 py-1.5 text-xs font-semibold text-white hover:bg-[#dc581f]">Save</button>
                                    <button type="button" class="cancel-edit-btn rounded-lg border border-stone-300 bg-white px-4 py-1.5 text-xs font-semibold text-stone-600 hover:bg-stone-100">Cancel</button>
                                </div>
                            </form>
                        @endif

                        {{-- reply --}}
                        @if ($me)
                            <form method="POST" action="/comments/{{ $c->comment_id }}/replies" class="reply-form mt-2 hidden">
                                @csrf
                                <textarea name="reply" rows="2" required maxlength="1000" placeholder="Write a reply..."
                                        class="w-full rounded-xl border border-stone-300 bg-white px-3 py-2 text-sm focus:border-[#e77c4f] focus:outline-none focus:ring-1 focus:ring-[#e77c4f]"></textarea>
                                <div class="mt-2 flex gap-2">
                                    <button type="submit" class="rounded-lg bg-[#e77c4f] px-4 py-1.5 text-xs font-semibold text-white hover:bg-[#dc581f]">Reply</button>
                                    <button type="button" class="reply-cancel-btn rounded-lg border border-stone-300 bg-white px-4 py-1.5 text-xs font-semibold text-stone-600 hover:bg-stone-100">Cancel</button>
                                </div>
                            </form>
                        @endif

                        {{-- replies --}}
                        @if ($thread->isNotEmpty())
                            <div class="mt-3 space-y-3 border-l-2 border-stone-200 pl-4">
                                @foreach ($thread as $r)
                                    <div class="flex gap-2.5">
                                        <div class="h-7 w-7 shrink-0 overflow-hidden rounded-full bg-stone-200">
                                            @if ($pic($r->profile_pic))
                                                <img src="{{ $pic($r->profile_pic) }}" class="h-full w-full object-cover" alt="">
                                            @endif
                                        </div>

                                        <div class="flex-1" data-reply>
                                            <p class="text-xs font-semibold text-green-950">
                                                {{ $r->username }}
                                                <span class="ml-2 font-normal text-stone-500">{{ \Carbon\Carbon::parse($r->created_at)->diffForHumans() }}</span>
                                            </p>

                                            <p class="reply-text text-sm text-stone-700">{{ $r->text }}</p>

                                            @if ($me && (string) $r->user_id === (string) $me['user_id'])
                                                {{-- edit or delete --}}
                                                <div class="reply-actions mt-0.5 flex items-center gap-3 text-xs">
                                                    <button type="button" class="edit-reply-btn text-stone-500 hover:text-[#e77c4f]">Edit</button>

                                                    <form method="POST" action="/replies/{{ $r->reply_id }}"
                                                        onsubmit="return confirm('Delete this reply?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="text-stone-500 hover:text-red-600">Delete</button>
                                                    </form>
                                                </div>

                                                {{-- edit form --}}
                                                <form method="POST" action="/replies/{{ $r->reply_id }}" class="edit-reply-form mt-2 hidden">
                                                    @csrf
                                                    @method('PUT')
                                                    <textarea name="reply" rows="2" required maxlength="1000"
                                                            class="w-full rounded-xl border border-stone-300 bg-white px-3 py-2 text-sm focus:border-[#e77c4f] focus:outline-none focus:ring-1 focus:ring-[#e77c4f]">{{ $r->text }}</textarea>
                                                    <div class="mt-2 flex gap-2">
                                                        <button type="submit"
                                                                class="rounded-lg bg-[#e77c4f] px-4 py-1.5 text-xs font-semibold text-white hover:bg-[#dc581f]">Save</button>
                                                        <button type="button"
                                                                class="edit-reply-cancel-btn rounded-lg border border-stone-300 bg-white px-4 py-1.5 text-xs font-semibold text-stone-600 hover:bg-stone-100">Cancel</button>
                                                    </div>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-sm text-stone-500">No comments yet. Be the first!</p>
            @endforelse
        </div>
    </section>
</main>

@include('components.footer')

{{-- servings scaler --}}
<script>
    (function () {
        var base = {{ $base }}, current = base;
        var val = document.getElementById('serv-value');
        var caption = document.getElementById('servings-caption');

        function parse(s) {
            s = s.trim();
            if (s.indexOf('/') !== -1) { var p = s.split('/'); return parseFloat(p[0]) / parseFloat(p[1]); }
            return parseFloat(s);
        }

        function render() {
            val.textContent = current;
            caption.textContent = 'For ' + current + ' servings';
            document.querySelectorAll('.amt').forEach(function (el) {
                var n = parse(el.dataset.base) * current / base;
                el.textContent = +n.toFixed(2);
            });
        }

        document.getElementById('serv-minus').addEventListener('click', function () { if (current > 1) { current--; render(); } });
        document.getElementById('serv-plus').addEventListener('click', function () { if (current < 100) { current++; render(); } });
    })();
</script>

<script>
    (function () {
        var rows = Array.prototype.slice.call(document.querySelectorAll('.ing-row'));
        var countEl = document.getElementById('have-count');
        var key = 'ayomakan:ing:{{ $recipe->recipe_id }}:' + @json($have->implode(','));

        var state = rows.map(function (r) { return r.dataset.owned === '1'; });

        try {
            var saved = JSON.parse(sessionStorage.getItem(key));
            if (Array.isArray(saved) && saved.length === rows.length) state = saved;
        } catch (e) {}

        function paint() {
            var n = 0;
            rows.forEach(function (row, i) {
                var on = state[i];
                if (on) n++;

                var box = row.querySelector('.ing-box');
                box.textContent = on ? '✓' : '';
                box.classList.toggle('bg-green-900', on);
                box.classList.toggle('border-green-900', on);
                box.classList.toggle('text-white', on);
                box.classList.toggle('bg-white', !on);
                box.classList.toggle('border-stone-300', !on);

                row.querySelector('.ing-label').classList.toggle('font-semibold', !on);
                row.querySelector('.need-tag').classList.toggle('hidden', on);
            });
            countEl.textContent = n;
        }

        rows.forEach(function (row, i) {
            row.addEventListener('click', function () {
                state[i] = !state[i];
                paint();
                try { sessionStorage.setItem(key, JSON.stringify(state)); } catch (e) {}
            });
        });

        paint();
    })();
</script>

<script>
    (function () {
        function toggle(box, editing) {
            box.querySelector('.comment-text').classList.toggle('hidden', editing);
            box.querySelector('.comment-actions').classList.toggle('hidden', editing);
            box.querySelector('.edit-comment-form').classList.toggle('hidden', !editing);
        }

        document.querySelectorAll('.edit-comment-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var box = btn.closest('[data-comment]');
                toggle(box, true);
                box.querySelector('textarea').focus();
            });
        });

        document.querySelectorAll('.cancel-edit-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                toggle(btn.closest('[data-comment]'), false);
            });
        });
    })();
</script>

<script>
    (function () {
        document.querySelectorAll('.reply-toggle-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var form = btn.closest('[data-comment]').querySelector('.reply-form');
                form.classList.toggle('hidden');
                if (!form.classList.contains('hidden')) form.querySelector('textarea').focus();
            });
        });

        document.querySelectorAll('.reply-cancel-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                btn.closest('.reply-form').classList.add('hidden');
            });
        });
    })();
</script>

<script>
    (function () {
        function toggleReply(box, editing) {
            box.querySelector('.reply-text').classList.toggle('hidden', editing);
            box.querySelector('.reply-actions').classList.toggle('hidden', editing);
            box.querySelector('.edit-reply-form').classList.toggle('hidden', !editing);
        }

        document.querySelectorAll('.edit-reply-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var box = btn.closest('[data-reply]');
                toggleReply(box, true);
                box.querySelector('.edit-reply-form textarea').focus();
            });
        });

        document.querySelectorAll('.edit-reply-cancel-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                toggleReply(btn.closest('[data-reply]'), false);
            });
        });
    })();
</script>
@endsection