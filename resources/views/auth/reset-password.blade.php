@extends('layouts.app')

@section('title', 'Réinitialisation du mot de passe — EventFlow')

@section('content')
<div class="min-h-[80vh] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8 relative">
    <div class="absolute inset-0 bg-gradient-to-b from-indigo-950/20 via-slate-950 to-slate-950 pointer-events-none"></div>

    <div class="max-w-md w-full relative z-10 space-y-8 bg-slate-900/90 border border-slate-800 rounded-3xl p-8 sm:p-10 shadow-2xl backdrop-blur-xl">
        <div class="text-center">
            <div class="inline-flex w-12 h-12 rounded-2xl bg-indigo-600/20 text-indigo-400 border border-indigo-500/30 items-center justify-center text-xl mb-4 shadow-inner">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-white font-display tracking-tight">
                Nouveau mot de passe
            </h2>
            <p class="mt-2 text-sm text-slate-400">
                Définissez votre nouveau mot de passe sécurisé
            </p>
        </div>

        <form class="mt-8 space-y-6" action="{{ route('password.update') }}" method="POST">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="space-y-4">
                <div>
                    <label for="email" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">
                        Adresse e-mail
                    </label>
                    <input id="email" name="email" type="email" required value="{{ old('email', $email) }}"
                        class="w-full px-4 py-3 bg-slate-950/80 border border-slate-800 rounded-xl text-sm text-white focus:outline-none focus:border-indigo-500">
                    @error('email')
                        <p class="mt-1.5 text-xs text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">
                        Nouveau mot de passe
                    </label>
                    <input id="password" name="password" type="password" required placeholder="8+ caractères"
                        class="w-full px-4 py-3 bg-slate-950/80 border border-slate-800 rounded-xl text-sm text-white focus:outline-none focus:border-indigo-500">
                    @error('password')
                        <p class="mt-1.5 text-xs text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">
                        Confirmez le nouveau mot de passe
                    </label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required
                        class="w-full px-4 py-3 bg-slate-950/80 border border-slate-800 rounded-xl text-sm text-white focus:outline-none focus:border-indigo-500">
                </div>
            </div>

            <div>
                <button type="submit" class="w-full py-3.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-semibold text-sm shadow-lg shadow-indigo-600/30 transition flex items-center justify-center gap-2">
                    <i class="fa-solid fa-check text-xs"></i>
                    <span>Mettre à jour le mot de passe</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
