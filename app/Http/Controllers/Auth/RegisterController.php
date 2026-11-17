<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class RegisterController extends Controller
{
    /**
     * Show the registration form.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle incoming registration request.
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = User::create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => Hash::make($request->validated('password')),
            'role' => $request->validated('role'),
            'phone' => $request->validated('phone'),
            'is_active' => true,
        ]);

        Auth::login($user);

        if ($user->role === 'organizer') {
            return redirect()->route('organizer.dashboard')->with('success', 'Bienvenue sur EventFlow ! Votre compte organisateur est prêt.');
        }

        return redirect()->intended('/')->with('success', 'Votre compte a été créé avec succès !');
    }
}
