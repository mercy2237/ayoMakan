@php
    $u = session('user');

    $avatar = !empty($u['profile_pic'])
        ? config('services.supabase.url') . '/storage/v1/object/public/UserProfile/' . $u['profile_pic']
        : null;

    $active   = 'border-b-2 border-[#dc581f] text-[#e77c4f]';
    $inactive = 'hover:text-[#e77c4f]';
@endphp
<header class="border-b border-gray-300 bg-[#fff8e8] p-1">
    <nav class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3">
        {{-- Logo --}}
        <a href="/" class="shrink-0">
            <img src="{{ asset('logo.svg') }}" alt="AyoMakan" style="height: 36px; width: auto;">
        </a>

        {{-- Links --}}
        <ul class="flex items-center gap-8 text-sm font-medium text-gray-800">
            <li>
                <a href="/"
                   class="{{ request()->is('/') ? $active: $inactive}}">
                    Home
                </a>
            </li>
            <li>
                <a href="/recipe"
                   class="{{ request()->is('recipe') ? 'border-b-2 border-[#dc581f] text-[#e77c4f]' : 'hover:text-[e77c4f]' }}">
                    Recipe feed
                </a>
            </li>
            <li>
                <a href="/saved"
                   class="{{ request()->is('saved') ? 'border-b-2 border-[#dc581f] text-[#e77c4f]' : 'hover:text-[e77c4f]'}}">
                    Saved recipes
                </a>
            </li>
            <li>
                <a href="/liked"
                   class="{{ request()->is('liked') ?'border-b-2 border-[#dc581f] text-[#e77c4f]' : 'hover:text-[e77c4f]' }}">
                    Liked recipes
                </a>
            </li>
        </ul>

        {{-- Right side --}}
        <div class="flex items-center gap-4">
            <a href="/post"
               class="inline-block rounded-lg py-2 px-3 bg-[#e77c4f] text-sm text-white transition hover:bg-[#dc581f]">
                Post a recipe
            </a>

             @if ($u)
                {{-- Logged in: profile avatar --}}
                <form method="POST" action="/logout">
                    @csrf
                    <button type="submit" class="text-sm font-medium text-green-900 border-2 border-green-900 rounded-md px-4 py-2 hover:bg-green-900 hover:text-white transition">Log out</button>
                </form>

                <a href="/profile" class="block h-10 w-10 shrink-0 overflow-hidden rounded-full bg-stone-200">
                    @if ($avatar)
                        <img src="{{ $avatar }}" alt="{{ $u['username'] }}" class="h-full w-full object-cover">
                    @else
                        {{-- Generic avatar --}}
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"
                             class="h-full w-full translate-y-1 text-stone-400">
                            <path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10Zm0 2c-4.4 0-8 2.2-8 5v1h16v-1c0-2.8-3.6-5-8-5Z"/>
                        </svg>
                    @endif
                </a>
                
            @else
                {{-- Logged out --}}
                <a href="/login"
                   class="inline-block rounded-lg bg-green-900 px-3 py-2 text-sm text-white transition hover:bg-green-800">
                    Login
                </a>
            @endif
        </div>
    </nav>
</header> 