@extends('layouts.app')

@section('title', 'EventFlow — Billetterie Officielle & Réservation de Places en Direct')

@section('content')
<!-- Hero Section -->
<div class="relative overflow-hidden bg-gradient-to-b from-slate-900 via-slate-950 to-slate-950 py-20 lg:py-28">
    <!-- Ambient background glows -->
    <div class="absolute -top-40 left-1/2 -translate-x-1/2 w-[800px] h-[550px] bg-indigo-600/20 rounded-full blur-[150px] pointer-events-none"></div>
    <div class="absolute top-60 right-10 w-[450px] h-[450px] bg-violet-600/15 rounded-full blur-[130px] pointer-events-none"></div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 text-center">
        <!-- Floating Tagline Badge -->
        <div class="inline-flex items-center gap-2.5 px-4 py-1.5 rounded-full bg-indigo-500/10 border border-indigo-500/25 text-indigo-300 text-xs font-bold mb-6 shadow-sm backdrop-blur-md">
            <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
            <span>Billetterie Culturelle & Sportive Nouvelle Génération</span>
        </div>

        <h1 class="text-4xl sm:text-6xl lg:text-7xl font-extrabold font-display tracking-tight text-white max-w-5xl mx-auto leading-tight sm:leading-none">
            Vivez l'Émotion en Direct.<br>
            <span class="bg-gradient-to-r from-indigo-400 via-violet-300 to-pink-400 bg-clip-text text-transparent">
                Réservez Vos Places en Temps Réel.
            </span>
        </h1>

        <p class="mt-6 text-base sm:text-xl text-slate-300 max-w-2xl mx-auto font-normal leading-relaxed">
            Grands matchs, concerts majeurs et festivals d'exception. Choisissez précisément vos sièges sur plan interactif avec garantie absolue de verrouillage sans surréservation.
        </p>

        <!-- Search Bar Component -->
        <div class="mt-10 max-w-3xl mx-auto bg-slate-900/90 border border-slate-800 rounded-3xl p-3 shadow-2xl backdrop-blur-xl">
            <form action="{{ url('/events') }}" method="GET" class="flex flex-col sm:flex-row gap-2">
                <div class="relative flex-grow">
                    <div class="absolute inset-y-0 start-0 flex items-center ps-4 pointer-events-none text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-sm"></i>
                    </div>
                    <input type="text" name="search" placeholder="Rechercher un spectacle, artiste, stade, festival..."
                           class="w-full ps-11 pe-4 py-3 bg-slate-950/80 border border-slate-800 rounded-2xl text-xs sm:text-sm text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 transition">
                </div>

                <div class="sm:w-52">
                    <select name="category" class="w-full px-4 py-3 bg-slate-950/80 border border-slate-800 rounded-2xl text-xs sm:text-sm text-slate-300 focus:outline-none focus:border-indigo-500 transition">
                        <option value="">Toutes catégories</option>
                        <option value="football">Football & Botola</option>
                        <option value="concerts">Concerts & Live</option>
                        <option value="festivals">Festivals</option>
                        <option value="theatre">Théâtre & Comédie</option>
                        <option value="conferences">Conférences</option>
                    </select>
                </div>

                <button type="submit" class="px-7 py-3 rounded-2xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs sm:text-sm shadow-xl shadow-indigo-600/30 transition flex items-center justify-center gap-2 cursor-pointer">
                    <span>Explorer</span>
                    <i class="fa-solid fa-arrow-right text-xs"></i>
                </button>
            </form>
        </div>

        <!-- Quick City Filter Pills -->
        <div class="flex flex-wrap items-center justify-center gap-2 mt-5 text-xs text-slate-400">
            <span class="font-semibold text-slate-500 text-[11px] uppercase tracking-wider">Villes populaires :</span>
            <a href="{{ url('/events?city=Casablanca') }}" class="px-3 py-1 rounded-full bg-slate-900 border border-slate-800 hover:border-indigo-500/50 hover:text-white transition">Casablanca</a>
            <a href="{{ url('/events?city=Rabat') }}" class="px-3 py-1 rounded-full bg-slate-900 border border-slate-800 hover:border-indigo-500/50 hover:text-white transition">Rabat</a>
            <a href="{{ url('/events?city=Marrakech') }}" class="px-3 py-1 rounded-full bg-slate-900 border border-slate-800 hover:border-indigo-500/50 hover:text-white transition">Marrakech</a>
            <a href="{{ url('/events?city=Tanger') }}" class="px-3 py-1 rounded-full bg-slate-900 border border-slate-800 hover:border-indigo-500/50 hover:text-white transition">Tanger</a>
        </div>

        <!-- Social Proof & Security Metrics -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6 mt-16 max-w-4xl mx-auto pt-8 border-t border-slate-800/80">
            <div class="space-y-1">
                <p class="text-3xl font-black text-white font-display">100%</p>
                <p class="text-xs text-slate-400">Zéro Double Réservation (ACID)</p>
            </div>
            <div class="space-y-1">
                <p class="text-3xl font-black text-indigo-400 font-display">10 min</p>
                <p class="text-xs text-slate-400">Verrou Garanti des Sièges</p>
            </div>
            <div class="space-y-1">
                <p class="text-3xl font-black text-emerald-400 font-display">HMAC</p>
                <p class="text-xs text-slate-400">QR Code Infalsifiable</p>
            </div>
            <div class="space-y-1">
                <p class="text-3xl font-black text-violet-400 font-display">&lt; 1 ms</p>
                <p class="text-xs text-slate-400">Disponibilité Temps Réel</p>
            </div>
        </div>
    </div>
</div>

<!-- Category Quick Navigation -->
<div class="py-16 bg-slate-950 border-y border-slate-800/80">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-8">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-indigo-400">Univers Culturels & Sportifs</span>
                <h2 class="text-2xl font-bold text-white font-display mt-0.5">Explorez par Catégorie</h2>
            </div>
            <a href="{{ url('/events') }}" class="text-xs font-bold text-indigo-400 hover:text-indigo-300 flex items-center gap-1.5 transition">
                <span>Catalogue complet</span>
                <i class="fa-solid fa-chevron-right text-[10px]"></i>
            </a>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <!-- Sports -->
            <a href="{{ url('/events?category=sports') }}" class="group p-5 rounded-2xl bg-slate-900 border border-slate-800 hover:border-emerald-500/50 hover:bg-slate-900/80 transition-all duration-300 shadow-lg">
                <div class="w-12 h-12 rounded-xl bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 flex items-center justify-center text-xl mb-4 group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-futbol"></i>
                </div>
                <h3 class="font-bold text-white text-sm group-hover:text-emerald-300 transition">Sport & Compétitions</h3>
                <p class="text-[11px] text-slate-400 mt-1">Football, Basket, Tennis, Derbies</p>
            </a>

            <!-- Concerts -->
            <a href="{{ url('/events?category=concerts') }}" class="group p-5 rounded-2xl bg-slate-900 border border-slate-800 hover:border-violet-500/50 hover:bg-slate-900/80 transition-all duration-300 shadow-lg">
                <div class="w-12 h-12 rounded-xl bg-violet-500/10 text-violet-400 border border-violet-500/20 flex items-center justify-center text-xl mb-4 group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-music"></i>
                </div>
                <h3 class="font-bold text-white text-sm group-hover:text-violet-300 transition">Concerts & Live</h3>
                <p class="text-[11px] text-slate-400 mt-1">Artistes internationaux, Pop, Rock, Rap</p>
            </a>

            <!-- Festivals -->
            <a href="{{ url('/events?category=festivals') }}" class="group p-5 rounded-2xl bg-slate-900 border border-slate-800 hover:border-amber-500/50 hover:bg-slate-900/80 transition-all duration-300 shadow-lg">
                <div class="w-12 h-12 rounded-xl bg-amber-500/10 text-amber-400 border border-amber-500/20 flex items-center justify-center text-xl mb-4 group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-champagne-glasses"></i>
                </div>
                <h3 class="font-bold text-white text-sm group-hover:text-amber-300 transition">Festivals Majeurs</h3>
                <p class="text-[11px] text-slate-400 mt-1">Festivals de musique & arts de la scène</p>
            </a>

            <!-- Théâtre -->
            <a href="{{ url('/events?category=theatre') }}" class="group p-5 rounded-2xl bg-slate-900 border border-slate-800 hover:border-rose-500/50 hover:bg-slate-900/80 transition-all duration-300 shadow-lg">
                <div class="w-12 h-12 rounded-xl bg-rose-500/10 text-rose-400 border border-rose-500/20 flex items-center justify-center text-xl mb-4 group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-masks-theater"></i>
                </div>
                <h3 class="font-bold text-white text-sm group-hover:text-rose-300 transition">Théâtre & Comédie</h3>
                <p class="text-[11px] text-slate-400 mt-1">Pièces classiques, stand-up, one-man show</p>
            </a>
        </div>
    </div>
</div>

<!-- Featured Events Section -->
@if (isset($featuredEvents) && $featuredEvents->count() > 0)
<div class="py-20 bg-slate-950">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-10">
            <div>
                <span class="text-indigo-400 text-xs font-bold uppercase tracking-wider">Sélection Officielle</span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-white font-display mt-0.5">Événements à la Une</h2>
            </div>
            <a href="{{ route('events.index') }}" class="text-xs font-bold text-indigo-400 hover:text-indigo-300 flex items-center gap-1.5 transition">
                <span>Voir tout l'agenda</span>
                <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            @foreach ($featuredEvents as $event)
                <div class="group bg-slate-900 border border-slate-800 rounded-3xl overflow-hidden hover:border-indigo-500/50 transition-all duration-300 flex flex-col shadow-xl glow-hover">
                    <div class="relative h-52 overflow-hidden bg-slate-950">
                        <img src="{{ $event->image_url }}" alt="{{ $event->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/20 to-transparent"></div>
                        <div class="absolute top-3 start-3">
                            <span class="px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-slate-950/80 backdrop-blur-md text-indigo-300 border border-indigo-500/30">
                                {{ $event->category->name }}
                            </span>
                        </div>
                        <div class="absolute bottom-3 start-3 flex items-center gap-1.5 text-xs font-semibold text-white bg-slate-900/90 backdrop-blur-md px-3 py-1 rounded-xl border border-slate-800">
                            <i class="fa-regular fa-calendar text-indigo-400"></i>
                            <span>{{ $event->start_time->format('d M Y à H:i') }}</span>
                        </div>
                    </div>

                    <div class="p-6 flex-grow flex flex-col justify-between space-y-4">
                        <div>
                            <h3 class="font-bold text-white text-base sm:text-lg group-hover:text-indigo-300 transition line-clamp-1">
                                <a href="{{ route('events.show', $event->slug) }}">{{ $event->title }}</a>
                            </h3>
                            <p class="text-xs text-slate-400 mt-1 flex items-center gap-1.5">
                                <i class="fa-solid fa-location-dot text-rose-500"></i>
                                <span>{{ $event->venue->name }} — {{ $event->venue->city }}</span>
                            </p>
                        </div>

                        <div class="pt-4 border-t border-slate-800/80 flex items-center justify-between">
                            <div>
                                <span class="text-[10px] text-slate-500 uppercase tracking-wider block">À partir de</span>
                                <span class="text-lg font-black text-white font-display">
                                    {{ number_format($event->starting_price, 2) }} <span class="text-xs font-normal text-slate-400">MAD</span>
                                </span>
                            </div>

                            <a href="{{ route('events.show', $event->slug) }}" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs shadow-md shadow-indigo-600/30 transition flex items-center gap-1.5">
                                <span>Réserver</span>
                                <i class="fa-solid fa-arrow-right text-[10px]"></i>
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endif

<!-- How It Works Walkthrough Section -->
<div id="how-it-works" class="py-20 bg-slate-900/60 border-t border-slate-800/80">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto mb-16 space-y-2">
            <span class="text-indigo-400 text-xs font-bold uppercase tracking-wider">Processus Intuitif & Garanti</span>
            <h2 class="text-3xl font-extrabold text-white font-display">Comment Réserver en 4 Étapes</h2>
            <p class="text-slate-400 text-xs sm:text-sm">Une architecture haute sécurité qui élimine tout risque de conflit et garantit vos places.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="p-6 rounded-3xl bg-slate-950 border border-slate-800 space-y-3 relative hover:border-indigo-500/40 transition">
                <div class="w-12 h-12 rounded-2xl bg-indigo-600/20 text-indigo-400 border border-indigo-500/30 flex items-center justify-center font-black text-lg">1</div>
                <h4 class="font-bold text-white text-sm">Choix Précis sur Plan</h4>
                <p class="text-xs text-slate-400 leading-relaxed">Visualisez les zones et sélectionnez jusqu'à 6 sièges directement sur le plan SVG interactif.</p>
            </div>

            <div class="p-6 rounded-3xl bg-slate-950 border border-slate-800 space-y-3 relative hover:border-violet-500/40 transition">
                <div class="w-12 h-12 rounded-2xl bg-violet-600/20 text-violet-400 border border-violet-500/30 flex items-center justify-center font-black text-lg">2</div>
                <h4 class="font-bold text-white text-sm">Verrouillage 10 Minutes</h4>
                <p class="text-xs text-slate-400 leading-relaxed">Vos sièges sont immédiatement bloqués via transaction SQL pessimiste. Personne d'autre ne peut les réserver.</p>
            </div>

            <div class="p-6 rounded-3xl bg-slate-950 border border-slate-800 space-y-3 relative hover:border-pink-500/40 transition">
                <div class="w-12 h-12 rounded-2xl bg-pink-600/20 text-pink-400 border border-pink-500/30 flex items-center justify-center font-black text-lg">3</div>
                <h4 class="font-bold text-white text-sm">Paiement Sécurisé</h4>
                <p class="text-xs text-slate-400 leading-relaxed">Réglez via notre passerelle bancaire protégée avec clé d'idempotence stricte empêchant les doubles débits.</p>
            </div>

            <div class="p-6 rounded-3xl bg-slate-950 border border-slate-800 space-y-3 relative hover:border-emerald-500/40 transition">
                <div class="w-12 h-12 rounded-2xl bg-emerald-600/20 text-emerald-400 border border-emerald-500/30 flex items-center justify-center font-black text-lg">4</div>
                <h4 class="font-bold text-white text-sm">E-Billet Infalsifiable</h4>
                <p class="text-xs text-slate-400 leading-relaxed">Accédez instantanément à vos billets électroniques avec QR Code vectoriel signé en HMAC-SHA256.</p>
            </div>
        </div>
    </div>
</div>
@endsection
