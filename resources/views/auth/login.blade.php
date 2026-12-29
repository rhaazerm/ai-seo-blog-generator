@extends('layouts.guest')

@section('title', 'Sign In')

@section('content')
    <div class="bg-white rounded-xl border border-slate-200 p-7 sm:p-8">
        <div class="mb-6">
            <h1 class="text-xl font-semibold tracking-tight text-slate-900">Sign in to RankDraft</h1>
            <p class="mt-1 text-sm text-slate-500">Queue 1,000+ word SEO articles and export publish-ready Markdown or HTML.</p>
        </div>

        {{-- One-Click Demo Login --}}
        <div class="mb-6 rounded-lg bg-slate-50 border border-slate-200 p-4">
            <div class="mb-3">
                <p class="text-xs font-medium text-slate-900">Sandbox Demo Workspace</p>
                <p class="text-xs text-slate-500 mt-0.5">Sign in instantly with 3 completed 1,100+ word SEO articles, checklists, and export previews.</p>
            </div>
            <form method="POST" action="{{ route('demo.login') }}">
                @csrf
                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium transition cursor-pointer">
                    One-Click Demo Login
                    <span aria-hidden="true">&rarr;</span>
                </button>
            </form>
            <p class="mt-2.5 text-[11px] text-slate-500 flex items-center justify-between">
                <span>Account: <code class="font-mono text-slate-700">demo@rankdraft.ai</code></span>
                <span>Password: <code class="font-mono text-slate-700">password</code></span>
            </p>
        </div>

        <div class="relative my-6">
            <div class="absolute inset-0 flex items-center">
                <div class="w-full border-t border-slate-200"></div>
            </div>
            <div class="relative flex justify-center text-xs">
                <span class="bg-white px-2.5 text-slate-400">or continue with email</span>
            </div>
        </div>

        <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-xs font-medium text-slate-700 mb-1.5">Email address</label>
                <input id="email"
                       name="email"
                       type="email"
                       value="{{ old('email') }}"
                       required
                       autofocus
                       autocomplete="username"
                       placeholder="name@company.com"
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
                       autocomplete="current-password"
                       placeholder="••••••••"
                       class="block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-600 focus:ring-1 focus:ring-indigo-600 focus:outline-none transition">
                @error('password')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-between pt-0.5">
                <label class="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-600">
                    <span>Keep me signed in</span>
                </label>
            </div>

            <button type="submit"
                    class="w-full py-2 px-4 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-sm font-medium transition cursor-pointer">
                Sign in
            </button>
        </form>
    </div>

    <p class="mt-5 text-center text-xs text-slate-500">
        New to RankDraft?
        <a href="{{ route('register') }}" class="font-medium text-slate-900 hover:text-indigo-600 underline underline-offset-4">Create an account</a>
    </p>
@endsection
