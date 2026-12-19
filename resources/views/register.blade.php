@extends('whole.master')
@section('content')
@include('components.header')

<div class="flex min-h-[80vh] items-center justify-center px-4 py-8">
    <div class="w-full max-w-md rounded-3xl border border-stone-200 bg-white p-8 shadow-sm">
        <h1 class="text-2xl font-bold text-green-950">Create an account</h1>

        <form method="POST" action="/register" enctype="multipart/form-data" class="mt-6 space-y-4">
            @csrf

            {{-- Profile picture --}}
            <div class="flex items-center gap-4">
                <div class="h-20 w-20 shrink-0 overflow-hidden rounded-full bg-stone-200">
                    <img id="preview" class="hidden h-full w-full object-cover" alt="">
                    <svg id="placeholder" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"
                         class="h-full w-full translate-y-2 text-stone-400">
                        <path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10Zm0 2c-4.4 0-8 2.2-8 5v1h16v-1c0-2.8-3.6-5-8-5Z"/>
                    </svg>
                </div>
                <div>
                    <label for="profile_pic" class="mb-1 block text-sm font-medium text-stone-700">
                        Profile picture <span class="text-stone-400">(optional)</span>
                    </label>
                    <input id="profile_pic" type="file" name="profile_pic" accept="image/*"
                           class="text-sm text-stone-600 file:mr-3 file:rounded-full file:border-0 file:bg-green-100 file:px-4 file:py-2 file:font-semibold file:text-green-900">
                    @error('profile_pic')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="username" class="mb-1 block text-sm font-medium text-stone-700">Username</label>
                <input id="username" type="text" name="username" value="{{ old('username') }}" required
                       class="w-full rounded-xl border border-stone-300 px-4 py-2.5 focus:border-green-700 focus:outline-none focus:ring-1 focus:ring-green-700">
                @error('username')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="mb-1 block text-sm font-medium text-stone-700">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required
                       class="w-full rounded-xl border border-stone-300 px-4 py-2.5 focus:border-green-700 focus:outline-none focus:ring-1 focus:ring-green-700">
                @error('email')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="mb-1 block text-sm font-medium text-stone-700">Password</label>
                <input id="password" type="password" name="password" required
                       class="w-full rounded-xl border border-stone-300 px-4 py-2.5 focus:border-green-700 focus:outline-none focus:ring-1 focus:ring-green-700">
                @error('password')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="mb-1 block text-sm font-medium text-stone-700">Confirm password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required
                       class="w-full rounded-xl border border-stone-300 px-4 py-2.5 focus:border-green-700 focus:outline-none focus:ring-1 focus:ring-green-700">
            </div>

            @if ($errors->any())
                <p class="text-sm text-red-600">{{ $errors->first() }}</p>
            @endif
            <button type="submit"
                    class="w-full rounded-xl bg-green-900 py-2.5 font-semibold text-white transition hover:bg-green-800">
                Sign up
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-stone-500">
            Already have an account?
            <a href="/login" class="font-semibold text-green-900 hover:underline">Log in</a>
        </p>
    </div>
</div>

<script>
    document.getElementById('profile_pic').addEventListener('change', function () {
        const file = this.files[0];
        if (!file) return;
        const img = document.getElementById('preview');
        img.src = URL.createObjectURL(file);
        img.classList.remove('hidden');
        document.getElementById('placeholder').classList.add('hidden');
    });
</script>
@include('components.footer')
@endsection