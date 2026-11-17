@extends('layouts.app')

@section('title', 'Créer un compte — EventFlow')

@section('content')
<div class="min-h-[85vh] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8 relative">
    <!-- Ambient Backdrop Glow -->
    <div class="absolute -top-24 left-1/2 -translate-x-1/2 w-96 h-96 bg-indigo-600/15 rounded-full blur-3xl pointer-events-none"></div>

    <div class="max-w-xl w-full relative z-10 space-y-8 bg-slate-900/90 border border-slate-800 rounded-3xl p-8 sm:p-10 shadow-2xl backdrop-blur-xl">
        <!-- Header -->
        <div class="text-center">
            <div class="inline-flex w-14 h-14 rounded-2xl bg-indigo-600/20 text-indigo-400 border border-indigo-500/30 items-center justify-center text-2xl mb-4 shadow-inner">
                <i class="fa-solid fa-user-plus"></i>
            </div>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-white font-display tracking-tight">
                Rejoignez EventFlow
            </h2>
            <p class="mt-2 text-sm text-slate-400">
                Créez votre profil en quelques secondes pour réserver ou organiser des événements
            </p>
        </div>

        <!-- Form -->
        <form class="mt-8 space-y-6" action="{{ route('register') }}" method="POST">
            @csrf

            <!-- Role Selector Cards -->
            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-3">
                    Type de profil
                </label>
                <div class="grid grid-cols-2 gap-4">
                    <label class="cursor-pointer">
                        <input type="radio" name="role" value="customer" class="peer sr-only" {{ old('role', request('role', 'customer')) === 'customer' ? 'checked' : '' }}>
                        <div class="p-4 rounded-2xl bg-slate-950/60 border border-slate-800 peer-checked:border-indigo-500 peer-checked:bg-indigo-600/15 peer-checked:ring-1 peer-checked:ring-indigo-500 transition text-center hover:border-slate-700">
                            <i class="fa-solid fa-ticket text-xl text-indigo-400 mb-2"></i>
                            <p class="font-bold text-sm text-white">Spectateur / Client</p>
                            <p class="text-[11px] text-slate-400 mt-0.5">Réserver des places et spectacles</p>
                        </div>
                    </label>

                    <label class="cursor-pointer">
                        <input type="radio" name="role" value="organizer" class="peer sr-only" {{ old('role', request('role')) === 'organizer' ? 'checked' : '' }}>
                        <div class="p-4 rounded-2xl bg-slate-950/60 border border-slate-800 peer-checked:border-indigo-500 peer-checked:bg-indigo-600/15 peer-checked:ring-1 peer-checked:ring-indigo-500 transition text-center hover:border-slate-700">
                            <i class="fa-solid fa-calendar-plus text-xl text-indigo-400 mb-2"></i>
                            <p class="font-bold text-sm text-white">Organisateur</p>
                            <p class="text-[11px] text-slate-400 mt-0.5">Créer et piloter des événements</p>
                        </div>
                    </label>
                </div>
                @error('role')
                    <p class="mt-1.5 text-xs text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-4">
                <!-- Full Name -->
                <div>
                    <label for="name" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">
                        Nom complet
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 start-0 flex items-center ps-3.5 pointer-events-none text-slate-400">
                            <i class="fa-regular fa-user text-sm"></i>
                        </div>
                        <input id="name" name="name" type="text" required value="{{ old('name') }}"
                            placeholder="Ahmed Benani"
                            class="w-full ps-10 pe-4 py-3 bg-slate-950/80 border @error('name') border-rose-500 @else border-slate-800 @enderror rounded-xl text-sm text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition shadow-inner">
                    </div>
                    @error('name')
                        <p class="mt-1.5 text-xs text-rose-400 flex items-center gap-1">
                            <i class="fa-solid fa-circle-exclamation text-[10px]"></i> {{ $message }}
                        </p>
                    @enderror
                </div>

                <!-- Email & Phone Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="email" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">
                            Adresse e-mail
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 start-0 flex items-center ps-3.5 pointer-events-none text-slate-400">
                                <i class="fa-regular fa-envelope text-sm"></i>
                            </div>
                            <input id="email" name="email" type="email" required value="{{ old('email') }}"
                                placeholder="ahmed@exemple.ma"
                                class="w-full ps-10 pe-4 py-3 bg-slate-950/80 border @error('email') border-rose-500 @else border-slate-800 @enderror rounded-xl text-sm text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition shadow-inner">
                        </div>
                        @error('email')
                            <p class="mt-1.5 text-xs text-rose-400 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation text-[10px]"></i> {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <div>
                        <label for="phone" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">
                            Téléphone <span class="text-slate-500 font-normal">(Optionnel)</span>
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 start-0 flex items-center ps-3.5 pointer-events-none text-slate-400">
                                <i class="fa-solid fa-phone text-sm"></i>
                            </div>
                            <input id="phone" name="phone" type="tel" value="{{ old('phone') }}"
                                placeholder="+212 600 000 000"
                                class="w-full ps-10 pe-4 py-3 bg-slate-950/80 border @error('phone') border-rose-500 @else border-slate-800 @enderror rounded-xl text-sm text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition shadow-inner">
                        </div>
                        @error('phone')
                            <p class="mt-1.5 text-xs text-rose-400 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation text-[10px]"></i> {{ $message }}
                            </p>
                        @enderror
                    </div>
                </div>

                <!-- Password & Confirmation Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="password" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">
                            Mot de passe
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 start-0 flex items-center ps-3.5 pointer-events-none text-slate-400">
                                <i class="fa-solid fa-key text-sm"></i>
                            </div>
                            <input id="password" name="password" type="password" required
                                placeholder="8+ caractères"
                                class="w-full ps-10 pe-10 py-3 bg-slate-950/80 border @error('password') border-rose-500 @else border-slate-800 @enderror rounded-xl text-sm text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition shadow-inner">
                            <button type="button" onclick="togglePasswordVisibility('password', this)" class="absolute inset-y-0 end-0 flex items-center pe-3 text-slate-400 hover:text-white transition cursor-pointer" title="Afficher/Masquer">
                                <i class="fa-solid fa-eye text-xs"></i>
                            </button>
                        </div>
                        @error('password')
                            <p class="mt-1.5 text-xs text-rose-400 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation text-[10px]"></i> {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">
                            Confirmez le mot de passe
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 start-0 flex items-center ps-3.5 pointer-events-none text-slate-400">
                                <i class="fa-solid fa-check-double text-sm"></i>
                            </div>
                            <input id="password_confirmation" name="password_confirmation" type="password" required
                                placeholder="Répéter mot de passe"
                                class="w-full ps-10 pe-10 py-3 bg-slate-950/80 border border-slate-800 rounded-xl text-sm text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition shadow-inner">
                            <button type="button" onclick="togglePasswordVisibility('password_confirmation', this)" class="absolute inset-y-0 end-0 flex items-center pe-3 text-slate-400 hover:text-white transition cursor-pointer" title="Afficher/Masquer">
                                <i class="fa-solid fa-eye text-xs"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Terms & Conditions Checkbox -->
            <div>
                <label class="flex items-start gap-3 cursor-pointer">
                    <input type="checkbox" name="terms" value="1" required class="mt-0.5 w-4 h-4 rounded bg-slate-950 border-slate-800 text-indigo-600 focus:ring-indigo-500 focus:ring-offset-slate-900">
                    <span class="text-xs text-slate-400 leading-relaxed">
                        J'accepte les <a href="#" class="text-indigo-400 hover:underline">Conditions Générales d'Utilisation</a> et la <a href="#" class="text-indigo-400 hover:underline">Politique de Confidentialité</a>.
                    </span>
                </label>
                @error('terms')
                    <p class="mt-1.5 text-xs text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <!-- Submit Button -->
            <div>
                <button type="submit" class="w-full py-3.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-semibold text-sm shadow-xl shadow-indigo-600/30 hover:shadow-indigo-600/50 transition flex items-center justify-center gap-2 cursor-pointer glow-hover">
                    <span>Créer mon compte</span>
                    <i class="fa-solid fa-arrow-right text-xs"></i>
                </button>
            </div>

            <!-- Login Switcher -->
            <div class="text-center pt-4 border-t border-slate-800">
                <p class="text-xs text-slate-400">
                    Vous avez déjà un compte ?
                    <a href="{{ route('login') }}" class="font-semibold text-indigo-400 hover:text-indigo-300 ms-1 transition">
                        Se connecter
                    </a>
                </p>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function togglePasswordVisibility(inputId, btn) {
        const input = document.getElementById(inputId);
        const icon = btn.querySelector('i');
        if (input.type === 'password') {
            input.type = 'text';
            icon.className = 'fa-solid fa-eye-slash text-xs';
        } else {
            input.type = 'password';
            icon.className = 'fa-solid fa-eye text-xs';
        }
    }
</script>
@endpush
@endsection