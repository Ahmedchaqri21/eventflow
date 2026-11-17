@extends('layouts.app')

@section('title', $event->title . ' — Billetterie EventFlow')

@section('content')
<div class="py-10 bg-slate-950">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">

        <!-- Breadcrumb Navigation -->
        <nav class="flex items-center text-xs text-slate-400 space-x-2">
            <a href="{{ url('/') }}" class="hover:text-white transition flex items-center gap-1">
                <i class="fa-solid fa-house text-[10px]"></i>
                <span>Accueil</span>
            </a>
            <span class="text-slate-600">/</span>
            <a href="{{ route('events.index') }}" class="hover:text-white transition">Événements</a>
            <span class="text-slate-600">/</span>
            <span class="text-indigo-400 font-medium truncate max-w-xs sm:max-w-md">{{ $event->title }}</span>
        </nav>

        <!-- Hero Header Card with Ambient Poster Glow -->
        <div class="relative bg-slate-900/90 border border-slate-800 rounded-3xl overflow-hidden shadow-2xl backdrop-blur-xl">
            <!-- Ambient Background Glow -->
            <div class="absolute -top-32 -left-32 w-96 h-96 bg-indigo-600/15 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-32 -right-32 w-96 h-96 bg-violet-600/10 rounded-full blur-3xl pointer-events-none"></div>

            <div class="grid grid-cols-1 lg:grid-cols-12 relative z-10">
                <!-- Visual / Poster Column -->
                <div class="lg:col-span-5 relative h-80 lg:h-auto min-h-[360px] bg-slate-950 overflow-hidden group">
                    <img src="{{ $event->image_url }}" alt="{{ $event->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
                    <div class="absolute inset-0 bg-gradient-to-t lg:bg-gradient-to-r from-slate-900 via-slate-900/30 to-transparent"></div>
                    
                    <!-- Floating Category Badge -->
                    <div class="absolute top-4 left-4 z-20">
                        <span class="px-3.5 py-1.5 rounded-full text-xs font-bold uppercase tracking-wider bg-slate-950/80 text-indigo-300 border border-indigo-500/40 backdrop-blur-md shadow-lg">
                            <i class="fa-solid fa-tag text-[10px] me-1 text-indigo-400"></i>
                            {{ $event->category->name }}
                        </span>
                    </div>
                </div>

                <!-- Main Info Column -->
                <div class="lg:col-span-7 p-6 sm:p-10 flex flex-col justify-between space-y-6">
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-2">
                                @if ($event->status === 'published')
                                    <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 flex items-center gap-1.5 shadow-sm">
                                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                                        Billetterie Ouverte
                                    </span>
                                @else
                                    <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-amber-500/15 text-amber-400 border border-amber-500/30">
                                        {{ strtoupper($event->status) }}
                                    </span>
                                @endif
                                <span class="text-xs text-slate-400 flex items-center gap-1">
                                    <i class="fa-solid fa-shield-halved text-emerald-400"></i>
                                    Billetterie Officielle
                                </span>
                            </div>

                            <!-- Share Button -->
                            <button type="button" onclick="navigator.clipboard.writeText(window.location.href); alert('Lien de l\'événement copié dans le presse-papier !');"
                                    class="p-2.5 rounded-xl bg-slate-950 border border-slate-800 text-slate-400 hover:text-white hover:border-slate-700 text-xs transition flex items-center gap-1.5" title="Partager">
                                <i class="fa-solid fa-share-nodes"></i>
                                <span class="hidden sm:inline">Partager</span>
                            </button>
                        </div>

                        <h1 class="text-2xl sm:text-4xl font-extrabold text-white font-display leading-tight tracking-tight">
                            {{ $event->title }}
                        </h1>

                        <!-- Practical Info Pills -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 pt-2 text-xs">
                            <div class="flex items-center gap-3.5 p-3.5 rounded-2xl bg-slate-950/70 border border-slate-800 shadow-sm">
                                <div class="w-10 h-10 rounded-xl bg-indigo-600/20 text-indigo-400 flex items-center justify-center text-base border border-indigo-500/30">
                                    <i class="fa-regular fa-calendar"></i>
                                </div>
                                <div>
                                    <p class="text-slate-400 font-medium text-[11px] uppercase tracking-wider">Date & Heure</p>
                                    <p class="font-bold text-white text-sm">{{ $event->start_time->format('l d F Y à H:i') }}</p>
                                </div>
                            </div>

                            <div class="flex items-center gap-3.5 p-3.5 rounded-2xl bg-slate-950/70 border border-slate-800 shadow-sm">
                                <div class="w-10 h-10 rounded-xl bg-rose-500/20 text-rose-400 flex items-center justify-center text-base border border-rose-500/30">
                                    <i class="fa-solid fa-location-dot"></i>
                                </div>
                                <div>
                                    <p class="text-slate-400 font-medium text-[11px] uppercase tracking-wider">Lieu & Ville</p>
                                    <p class="font-bold text-white text-sm">{{ $event->venue->name }} — {{ $event->venue->city }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Bottom Bar CTA -->
                    <div class="pt-6 border-t border-slate-800/80 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <span class="text-[11px] text-slate-400 uppercase font-semibold tracking-wider block">Tarif d'entrée</span>
                            <span class="text-2xl sm:text-3xl font-black text-white font-display">
                                À partir de {{ number_format($event->starting_price, 2) }} <span class="text-sm font-normal text-slate-400">MAD</span>
                            </span>
                        </div>

                        <a href="{{ url('/events/' . $event->slug . '/seats') }}" class="px-8 py-4 rounded-2xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-sm shadow-xl shadow-indigo-600/30 hover:shadow-indigo-600/50 transition-all text-center flex items-center justify-center gap-2.5 glow-hover">
                            <i class="fa-solid fa-couch text-sm"></i>
                            <span>Choisir mes places sur plan</span>
                            <i class="fa-solid fa-arrow-right text-xs"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Details Grid (Left 2 Cols, Right 1 Col) -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Left 2 Cols: Description & Seating Sections -->
            <div class="lg:col-span-2 space-y-8">
                <!-- Description Card -->
                <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 sm:p-8 space-y-4 shadow-xl">
                    <h3 class="text-lg sm:text-xl font-bold text-white font-display flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-indigo-600/20 text-indigo-400 flex items-center justify-center text-sm">
                            <i class="fa-solid fa-circle-info"></i>
                        </div>
                        <span>À propos de cet événement</span>
                    </h3>
                    <div class="text-slate-300 text-sm leading-relaxed whitespace-pre-line pt-2">
                        {{ $event->description }}
                    </div>
                </div>

                <!-- Seating Sections & Prices -->
                <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 sm:p-8 space-y-5 shadow-xl">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                        <h3 class="text-lg sm:text-xl font-bold text-white font-display flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-indigo-600/20 text-indigo-400 flex items-center justify-center text-sm">
                                <i class="fa-solid fa-layer-group"></i>
                            </div>
                            <span>Catégories de places & Tarification</span>
                        </h3>
                        <span class="text-xs text-slate-400 font-semibold">{{ $sections->count() }} zone(s) configurée(s)</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                        @foreach ($sections as $section)
                            <div class="p-4 rounded-2xl bg-slate-950/80 border border-slate-800/80 hover:border-slate-700 transition flex items-center justify-between group">
                                <div class="flex items-center gap-3">
                                    <span class="w-4 h-4 rounded-full shadow-md flex-shrink-0" style="background-color: {{ $section->color_code }};"></span>
                                    <div>
                                        <p class="font-bold text-white text-sm group-hover:text-indigo-300 transition">{{ $section->name }}</p>
                                        <p class="text-xs text-slate-500">{{ $section->seats()->count() }} places au plan interactif</p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <span class="text-base font-extrabold text-indigo-400 font-display">
                                        {{ number_format($section->price, 2) }} <span class="text-xs font-normal text-slate-500">MAD</span>
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Trust and Guarantee Banner -->
                <div class="p-5 rounded-2xl bg-slate-900/60 border border-slate-800/80 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-400">
                    <div class="flex items-center gap-3">
                        <i class="fa-solid fa-shield-check text-emerald-400 text-2xl"></i>
                        <div>
                            <strong class="text-white">Garantie EventFlow 100% Sécurisé</strong>
                            <p class="text-[11px] text-slate-400">Billets électroniques infalsifiables avec signature numérique HMAC-SHA256.</p>
                        </div>
                    </div>
                    <a href="{{ url('/events/' . $event->slug . '/seats') }}" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-semibold transition whitespace-nowrap">
                        Réserver maintenant →
                    </a>
                </div>
            </div>

            <!-- Right Column: Practical Info & Organizer Details -->
            <div class="space-y-6">
                <!-- Practical Info Card -->
                <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 sm:p-7 space-y-4 shadow-xl">
                    <h4 class="font-bold text-white text-xs uppercase tracking-wider text-slate-400 flex items-center gap-2">
                        <i class="fa-solid fa-compass text-indigo-400"></i>
                        <span>Informations Pratiques</span>
                    </h4>
                    
                    <ul class="space-y-3.5 text-xs text-slate-300">
                        <li class="flex items-start gap-3 p-3 rounded-xl bg-slate-950/60 border border-slate-800/80">
                            <i class="fa-solid fa-door-open text-indigo-400 mt-0.5 text-sm"></i>
                            <div>
                                <strong class="text-white block">Ouverture des portes</strong>
                                <p class="text-slate-400 text-[11px]">{{ $event->doors_open_at ? $event->doors_open_at->format('H:i') : '1h avant le coup d\'envoi' }}</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3 p-3 rounded-xl bg-slate-950/60 border border-slate-800/80">
                            <i class="fa-solid fa-map-pin text-rose-400 mt-0.5 text-sm"></i>
                            <div>
                                <strong class="text-white block">Adresse complète</strong>
                                <p class="text-slate-400 text-[11px]">{{ $event->venue->address }}</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3 p-3 rounded-xl bg-slate-950/60 border border-slate-800/80">
                            <i class="fa-solid fa-users text-indigo-400 mt-0.5 text-sm"></i>
                            <div>
                                <strong class="text-white block">Capacité d'accueil</strong>
                                <p class="text-slate-400 text-[11px]">{{ number_format($event->venue->capacity) }} spectateurs</p>
                            </div>
                        </li>
                    </ul>
                </div>

                <!-- Organizer Badge Card -->
                <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 sm:p-7 space-y-3.5 shadow-xl">
                    <h4 class="font-bold text-white text-xs uppercase tracking-wider text-slate-400 flex items-center gap-2">
                        <i class="fa-solid fa-user-tie text-indigo-400"></i>
                        <span>Organisateur Officiel</span>
                    </h4>
                    
                    <div class="flex items-center gap-3.5 pt-1">
                        <div class="w-12 h-12 rounded-2xl bg-indigo-600/20 border border-indigo-500/30 text-indigo-300 flex items-center justify-center font-black text-lg shadow-inner">
                            {{ strtoupper(substr($event->organizer->name, 0, 1)) }}
                        </div>
                        <div>
                            <p class="font-bold text-white text-sm">{{ $event->organizer->name }}</p>
                            <p class="text-[11px] text-emerald-400 flex items-center gap-1 mt-0.5">
                                <i class="fa-solid fa-circle-check"></i> Organisateur Certifié EventFlow
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Direct Reservation Sticky Card -->
                <div class="bg-gradient-to-br from-indigo-950/60 to-slate-900 border border-indigo-500/30 rounded-3xl p-6 space-y-4 shadow-2xl">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-indigo-300 block">Réservation instantanée</span>
                    <h5 class="text-white font-bold text-base">Prêt à assister à ce spectacle ?</h5>
                    <p class="text-xs text-slate-400">
                        Choisissez votre siège exact au rang souhaité et réservez-le immédiatement.
                    </p>
                    <a href="{{ url('/events/' . $event->slug . '/seats') }}" class="w-full py-3.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs shadow-lg shadow-indigo-600/30 transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-ticket"></i>
                        <span>Accéder au plan interactif</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection