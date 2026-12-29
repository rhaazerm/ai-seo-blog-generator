@extends('layouts.guest')

@section('title', 'Create Account')

@section('content')
    <div class="bg-white rounded-xl border border-slate-200 p-7 sm:p-8">
        <div class="mb-6">
            <h1 class="text-xl font-semibold tracking-tight text-slate-900">Create your account</h1>
            <p class="mt-1 text-sm text-slate-500">Start generating queued long-form SEO articles for your blog.</p>
        </div>

        <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
            @csrf

            <div>
                <label for="name" class="block text-xs font-medium text-slate-700 mb-1.5">Full name</label>
                <input id="name"
                       name="name"
                       type="text"
                       value="{{ old('name') }}"
                       required
                       autofocus
                       placeholder="Elena Vance"
                       class="block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-600 focus:ring-1 focus:ring-indigo-600 focus:outline-none transition">
                @error('name')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="block text-xs font-medium text-slate-700 mb-1.5">Work email</label>
                <input id="email"
                       name="email"
                       type="email"
                       value="{{ old('email') }}"
                       required
                       placeholder="elena@company.com"
                       class="block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-600 focus:ring-1 focus:ring-indigo-600 focus:outline-none transition">
                @error('email')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-xs font-medium text-slate-700 mb-1.5">Password</label>
                <input id="password"
                       name="password"
                       type="password"
                       required
                       placeholder="Minimum 8 characters"
                       class="block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-600 focus:ring-1 focus:ring-indigo-600 focus:outline-none transition">
                @error('password')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-medium text-slate-700 mb-1.5">Confirm password</label>
                <input id="password_confirmation"
                       name="password_confirmation"
                       type="password"
                       required
                       placeholder="Re-enter password"
                       class="block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-600 focus:ring-1 focus:ring-indigo-600 focus:outline-none transition">
            </div>

            <button type="submit"
                    class="w-full py-2 px-4 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium transition cursor-pointer">
                Create account
            </button>
        </form>
    </div>

    <p class="mt-5 text-center text-xs text-slate-500">
        Already have an account?
        <a href="{{ route('login') }}" class="font-medium text-slate-900 hover:text-indigo-600 underline underline-offset-4">Sign in</a>
    </p>
@endsection
