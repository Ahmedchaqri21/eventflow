@extends('layouts.app')

@section('title', 'Mon Profil — EventFlow')

@section('content')
<div class="py-12 bg-slate-950 min-h-screen">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-800 pb-6">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-indigo-400">Paramètres du Compte</span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-white font-display mt-0.5">Gestion du Profil</h1>
                <p class="text-xs text-slate-400">Gérez vos informations personnelles et votre sécurité d'accès</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-indigo-500/15 text-indigo-400 border border-indigo-500/30">
                    Rôle : {{ strtoupper($user->role) }}
                </span>
                <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 flex items-center gap-1.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                    ACTIF
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <!-- Informations Personnelles -->
            <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 sm:p-8 shadow-xl space-y-6">
                <div class="flex items-center gap-3 pb-4 border-b border-slate-800">
                    <div class="w-10 h-10 rounded-xl bg-indigo-600/20 text-indigo-400 border border-indigo-500/30 flex items-center justify-center">
                        <i class="fa-regular fa-id-card text-base"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-white text-base">Informations Personnelles</h3>
                        <p class="text-xs text-slate-400">Modifiez votre nom et coordonnées</p>
                    </div>
                </div>

                <form action="{{ route('profile.update') }}" method="POST" class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label for="name" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Nom complet</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 start-0 flex items-center ps-3.5 text-slate-500 text-xs">
                                <i class="fa-regular fa-user"></i>
                            </span>
                            <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required
                                class="w-full ps-10 pe-4 py-2.5 bg-slate-950 border @error('name') border-rose-500 @else border-slate-800 @enderror rounded-xl text-sm text-white focus:outline-none focus:border-indigo-500 transition shadow-inner">
                        </div>
                        @error('name')
                            <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="email" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Adresse e-mail</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 start-0 flex items-center ps-3.5 text-slate-500 text-xs">
                                <i class="fa-regular fa-envelope"></i>
                            </span>
                            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required
                                class="w-full ps-10 pe-4 py-2.5 bg-slate-950 border @error('email') border-rose-500 @else border-slate-800 @enderror rounded-xl text-sm text-white focus:outline-none focus:border-indigo-500 transition shadow-inner">
                        </div>
                        @error('email')
                            <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="phone" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Téléphone</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 start-0 flex items-center ps-3.5 text-slate-500 text-xs">
                                <i class="fa-solid fa-phone"></i>
                            </span>
                            <input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}"
                                class="w-full ps-10 pe-4 py-2.5 bg-slate-950 border @error('phone') border-rose-500 @else border-slate-800 @enderror rounded-xl text-sm text-white focus:outline-none focus:border-indigo-500 transition shadow-inner">
                        </div>
                        @error('phone')
                            <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="pt-4">
                        <button type="submit" class="w-full py-3 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-semibold text-sm shadow-lg shadow-indigo-600/30 transition flex items-center justify-center gap-2 cursor-pointer glow-hover">
                            <i class="fa-solid fa-check text-xs"></i>
                            <span>Enregistrer les modifications</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Sécurité & Mot de Passe -->
            <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 sm:p-8 shadow-xl space-y-6">
                <div class="flex items-center gap-3 pb-4 border-b border-slate-800">
                    <div class="w-10 h-10 rounded-xl bg-violet-600/20 text-violet-400 border border-violet-500/30 flex items-center justify-center">
                        <i class="fa-solid fa-lock text-base"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-white text-base">Sécurité du Compte</h3>
                        <p class="text-xs text-slate-400">Modifiez votre mot de passe</p>
                    </div>
                </div>

                <form action="{{ route('profile.password') }}" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="current_password" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Mot de passe actuel</label>
                        <div class="relative">
                            <input id="current_password" name="current_password" type="password" required
                                class="w-full ps-4 pe-10 py-2.5 bg-slate-950 border @error('current_password') border-rose-500 @else border-slate-800 @enderror rounded-xl text-sm text-white focus:outline-none focus:border-indigo-500 transition shadow-inner">
                            <button type="button" onclick="togglePasswordVisibility('current_password', this)" class="absolute inset-y-0 end-0 flex items-center pe-3 text-slate-400 hover:text-white transition cursor-pointer" title="Afficher/Masquer">
                                <i class="fa-solid fa-eye text-xs"></i>
                            </button>
                        </div>
                        @error('current_password')
                            <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="new_password" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Nouveau mot de passe</label>
                        <div class="relative">
                            <input id="new_password" name="password" type="password" required placeholder="8+ caractères"
                                class="w-full ps-4 pe-10 py-2.5 bg-slate-950 border @error('password') border-rose-500 @else border-slate-800 @enderror rounded-xl text-sm text-white focus:outline-none focus:border-indigo-500 transition shadow-inner">
                            <button type="button" onclick="togglePasswordVisibility('new_password', this)" class="absolute inset-y-0 end-0 flex items-center pe-3 text-slate-400 hover:text-white transition cursor-pointer" title="Afficher/Masquer">
                                <i class="fa-solid fa-eye text-xs"></i>
                            </button>
                        </div>
                        @error('password')
                            <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Confirmez le nouveau mot de passe</label>
                        <div class="relative">
                            <input id="password_confirmation" name="password_confirmation" type="password" required placeholder="Répéter mot de passe"
                                class="w-full ps-4 pe-10 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-sm text-white focus:outline-none focus:border-indigo-500 transition shadow-inner">
                            <button type="button" onclick="togglePasswordVisibility('password_confirmation', this)" class="absolute inset-y-0 end-0 flex items-center pe-3 text-slate-400 hover:text-white transition cursor-pointer" title="Afficher/Masquer">
                                <i class="fa-solid fa-eye text-xs"></i>
                            </button>
                        </div>
                    </div>

                    <div class="pt-4">
                        <button type="submit" class="w-full py-3 px-4 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-semibold text-sm border border-slate-700 transition flex items-center justify-center gap-2 cursor-pointer">
                            <i class="fa-solid fa-key text-xs"></i>
                            <span>Mettre à jour le mot de passe</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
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