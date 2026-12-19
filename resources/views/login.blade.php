@extends('whole.master')
@section('content')
@include('components.header')

<div class="flex min-h-[80vh] items-center justify-center px-4 py-8">
    <div class="w-full max-w-md rounded-3xl border border-stone-200 bg-white p-8 shadow-sm">
        <h1 class="text-2xl font-bold text-green-950">Welcome!</h1>
        <p class="mt-1 text-stone-500">Log in to save and like recipes.</p>

        @if (session('success'))
            <p class="mt-4 rounded-xl bg-green-100 px-4 py-2 text-sm text-green-900">
                {{ session('success') }}
            </p>
        @endif
        
        <form method="POST" action="/login" class="mt-6 space-y-4">
            @csrf

            <div>
                <label for="email" class="mb-1 block text-sm font-medium text-stone-700">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                       class="w-full rounded-xl border border-stone-300 px-4 py-2.5 focus:border-green-700 focus:outline-none focus:ring-1 focus:ring-green-700">
                
                @if ($errors->any())
                    <div style="background:#fee;color:#b00;padding:8px;margin-bottom:12px">
                        {{ $errors->first() }}
                    </div>
                @endif
                {{-- @error('email')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror --}}
            </div>

            <div>
                <label for="password" class="mb-1 block text-sm font-medium text-stone-700">Password</label>
                <input id="password" type="password" name="password" required
                       class="w-full rounded-xl border border-stone-300 px-4 py-2.5 focus:border-green-700 focus:outline-none focus:ring-1 focus:ring-green-700">
                @error('password')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <label class="flex items-center gap-2 text-sm text-stone-600">
                <input type="checkbox" name="remember" class="rounded border-stone-300"> Remember me
            </label>

            <button type="submit"
                    class="w-full rounded-xl bg-green-900 py-2.5 font-semibold text-white transition hover:bg-green-800">
                Log in
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-stone-500">
            No account yet?
            <a href="/register" class="font-semibold text-green-900 hover:underline">Sign up</a>
        </p>
    </div>
</div>
@include('components.footer')
@endsection