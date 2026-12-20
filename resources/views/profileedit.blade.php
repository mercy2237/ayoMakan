@extends('whole.master')
@section('content')
@include('components.header')

@php
    $avatar = !empty($profile->profile_pic)
        ? config('services.supabase.url') . '/storage/v1/object/public/UserProfile/' . $profile->profile_pic
        : null;
    $initial = mb_strtoupper(mb_substr($profile->username ?? '?', 0, 1));
@endphp

<main class="mx-auto max-w-2xl px-5 py-10">
    <div class="mb-6 flex items-center justify-between">
        <h1 class="text-3xl font-bold text-green-950">Edit profile</h1>
        <a href="/profile" class="text-sm text-stone-500 underline hover:text-[#e77c4f]">Cancel</a>
    </div>

    @if ($errors->any())
        <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-700">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="/profile" enctype="multipart/form-data"
          class="space-y-8 rounded-3xl border border-stone-200 bg-white p-6 shadow-sm md:p-8">
        @csrf
        @method('PUT')

        {{-- pic --}}
        <div class="flex items-center gap-5">
            <div class="h-24 w-24 shrink-0 overflow-hidden rounded-full border-4 border-[#fff1d6] bg-[#fff1d6]">
                <img id="avatar-preview" src="{{ $avatar }}" alt=""
                     class="h-full w-full object-cover {{ $avatar ? '' : 'hidden' }}">
                <div id="avatar-initial"
                     class="grid h-full w-full place-items-center text-3xl font-bold text-[#e77c4f] {{ $avatar ? 'hidden' : '' }}">
                    {{ $initial }}
                </div>
            </div>

            <div>
                <label for="profile_pic" class="mb-1 block text-sm font-semibold text-green-950">Profile photo</label>
                <input id="profile_pic" type="file" name="profile_pic" accept="image/png,image/jpeg,image/webp"
                       class="text-sm text-stone-600 file:mr-3 file:cursor-pointer file:rounded-full file:border-0 file:bg-green-100 file:px-4 file:py-2 file:font-semibold file:text-green-900">
                <p class="mt-1 text-xs text-stone-500">JPG, PNG or WEBP, up to 2MB.</p>

                @if ($avatar)
                    <label class="mt-2 flex cursor-pointer items-center gap-2 text-sm text-stone-600">
                        <input id="remove_pic" type="checkbox" name="remove_pic" value="1" class="rounded border-stone-300">
                        Remove current photo
                    </label>
                @endif
            </div>
        </div>

        {{-- username --}}
        <div>
            <label for="username" class="mb-1 block text-sm font-semibold text-green-950">Username</label>
            <input id="username" type="text" name="username" required maxlength="255"
                   value="{{ old('username', $profile->username) }}"
                   class="w-full rounded-xl border border-stone-300 px-4 py-2.5 focus:border-[#e77c4f] focus:outline-none focus:ring-1 focus:ring-[#e77c4f]">
        </div>

        {{-- pass --}}
        <div class="border-t border-stone-200 pt-6">
            <h2 class="text-lg font-bold text-green-950">Change password</h2>
            <p class="mb-4 text-sm text-stone-500">Leave empty to keep your current password.</p>

            <div class="space-y-4">
                <div>
                    <label for="password" class="mb-1 block text-sm font-medium text-stone-700">New password</label>
                    <input id="password" type="password" name="password" autocomplete="new-password"
                           class="w-full rounded-xl border border-stone-300 px-4 py-2.5 focus:border-[#e77c4f] focus:outline-none focus:ring-1 focus:ring-[#e77c4f]">
                </div>
                <div>
                    <label for="password_confirmation" class="mb-1 block text-sm font-medium text-stone-700">Confirm new password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password"
                           class="w-full rounded-xl border border-stone-300 px-4 py-2.5 focus:border-[#e77c4f] focus:outline-none focus:ring-1 focus:ring-[#e77c4f]">
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-3">
            <a href="/profile"
               class="rounded-xl border border-stone-300 bg-white px-6 py-2.5 text-sm font-semibold text-stone-700 transition hover:bg-stone-100">
                Cancel
            </a>
            <button type="submit" id="save-btn"
                    class="rounded-xl bg-[#e77c4f] px-8 py-2.5 text-sm font-semibold text-white transition hover:bg-[#dc581f] disabled:opacity-60">
                Save changes
            </button>
        </div>
    </form>
</main>

@include('components.footer')

<script>
    (function () {
        var fileInput = document.getElementById('profile_pic');
        var preview = document.getElementById('avatar-preview');
        var initial = document.getElementById('avatar-initial');
        var removeBox = document.getElementById('remove_pic');
        var originalSrc = preview.getAttribute('src');
        var hadAvatar = !!originalSrc;

        fileInput.addEventListener('change', function () {
            var f = this.files[0];
            if (!f) return;
            preview.src = URL.createObjectURL(f);
            preview.classList.remove('hidden');
            initial.classList.add('hidden');
            if (removeBox) removeBox.checked = false;
        });

        if (removeBox) {
            removeBox.addEventListener('change', function () {
                if (this.checked) {
                    fileInput.value = '';
                    preview.classList.add('hidden');
                    initial.classList.remove('hidden');
                } else if (hadAvatar) {
                    preview.src = originalSrc;
                    preview.classList.remove('hidden');
                    initial.classList.add('hidden');
                }
            });
        }

        document.querySelector('form').addEventListener('submit', function () {
            var b = document.getElementById('save-btn');
            b.disabled = true;
            b.textContent = 'Saving...';
        });
    })();
</script>
@endsection