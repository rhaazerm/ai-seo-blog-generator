<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Database\Seeders\DemoArticleSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function demoLogin(Request $request): RedirectResponse
    {
        $demoUser = User::where('email', DemoArticleSeeder::DEMO_EMAIL)->first();

        if (! $demoUser) {
            app(DemoArticleSeeder::class)->run();
            $demoUser = User::where('email', DemoArticleSeeder::DEMO_EMAIL)->firstOrFail();
        }

        Auth::login($demoUser, true);
        $request->session()->regenerate();

        return redirect()
            ->route('dashboard')
            ->with('status', 'Signed in to the pre-seeded Demo Account (Elena Vance). Inspect generated SEO articles or queue a new keyword.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
