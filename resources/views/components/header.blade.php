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
                   class="{{ request()->is('/') ? 'border-b-2 border-[#dc581f] text-[#e77c4f]' : 'hover:text-[e77c4f]' }}">
                    Home
                </a>
            </li>
            <li>
                <a href="/feed"
                   class="{{ request()->is('feed') ? 'border-b-2 border-[#dc581f] text-[#e77c4f]' : 'hover:text-[e77c4f]' }}">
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

            <a href="/profile" class="shrink-0">
                <img src="#"  class="h-8 w-8 rounded-full" alt="profile">
                {{-- # change with {{ auth()->user()->avatar_url }} habis database connected--}}
            </a>
        </div>
    </nav>
</header>