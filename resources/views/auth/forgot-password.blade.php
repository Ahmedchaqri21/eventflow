@extends('layouts.app')

@section('title', 'Mot de passe oublié — EventFlow')

@section('content')
<div class="min-h-[80vh] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8 relative">
    <div class="absolute inset-0 bg-gradient-to-b from-indigo-950/20 via-slate-950 to-slate-950 pointer-events-none"></div>

    <div class="max-w-md w-full relative z-10 space-y-8 bg-slate-900/90 border border-slate-800 rounded-3xl p-8 sm:p-10 shadow-2xl backdrop-blur-xl">
        <div class="text-center">
            <div class="inline-flex w-12 h-12 rounded-2xl bg-amber-500/20 text-amber-400 border border-amber-500/30 items-center justify-center text-xl mb-4 shadow-inner">
                <i class="fa-solid fa-key"></i>
            </div>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-white font-display tracking-tight">
                Mot de passe oublié
            </h2>
            <p class="mt-2 text-sm text-slate-400">
                Saisissez votre e-mail pour recevoir les instructions de réinitialisation sécurisée
            </p>
        </div>

        @if (session('demo_reset_link'))
            <div class="p-4 rounded-xl bg-indigo-500/10 border border-indigo-500/30 text-xs text-indigo-300">
                <p class="font-bold mb-1"><i class="fa-solid fa-circle-info me-1"></i> Mode Démonstration / Dev :</p>
                <p class="mb-2">Le lien de réinitialisation a été généré :</p>
                <a href="{{ session('demo_reset_link') }}" class="underline break-all text-white font-mono bg-slate-950/80 p-2 rounded block">
                    {{ session('demo_reset_link') }}
                </a>
            </div>
        @endif

        <form class="mt-8 space-y-6" action="{{ route('password.email') }}" method="POST">
            @csrf

            <div>
                <label for="email" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">
                    Votre adresse e-mail
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 start-0 flex items-center ps-3.5 pointer-events-none text-slate-400">
                        <i class="fa-regular fa-envelope text-sm"></i>
                    </div>
                    <input id="email" name="email" type="email" required value="{{ old('email') }}"
                        placeholder="nom@exemple.com"
                        class="w-full ps-10 pe-4 py-3 bg-slate-950/80 border @error('email') border-rose-500 @else border-slate-800 @enderror rounded-xl text-sm text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition">
                </div>
                @error('email')
                    <p class="mt-1.5 text-xs text-rose-400 flex items-center gap-1">
                        <i class="fa-solid fa-circle-exclamation text-[10px]"></i> {{ $message }}
                    </p>
                @enderror
            </div>

            <div>
                <button type="submit" class="w-full py-3.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-semibold text-sm shadow-lg shadow-indigo-600/30 transition flex items-center justify-center gap-2">
                    <i class="fa-solid fa-paper-plane text-xs"></i>
                    <span>Envoyer le lien de réinitialisation</span>
                </button>
            </div>

            <div class="text-center pt-4 border-t border-slate-800">
                <a href="{{ route('login') }}" class="text-xs text-slate-400 hover:text-white transition flex items-center justify-center gap-1.5">
                    <i class="fa-solid fa-arrow-left text-[10px]"></i>
                    <span>Retour à la connexion</span>
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
