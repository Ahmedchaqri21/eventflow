@extends('layouts.app')

@section('title', 'Catalogue des Événements — EventFlow')

@section('content')
<div class="py-10 bg-slate-950 min-h-screen">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

        <!-- Page Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 border-b border-slate-800 pb-6">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-indigo-400">Billetterie & Événements Officiels</span>
                <h1 class="text-3xl sm:text-4xl font-extrabold text-white font-display mt-1">Tous les Événements</h1>
                <p class="text-xs sm:text-sm text-slate-400 mt-1">Trouvez et réservez vos places pour les plus grands spectacles, matchs et festivals au Maroc</p>
            </div>
            <div class="text-xs text-slate-400 bg-slate-900 border border-slate-800 px-4 py-2 rounded-2xl self-start md:self-auto shadow">
                <span class="font-extrabold text-white font-mono">{{ $events->total() }}</span> événement(s) disponible(s)
            </div>
        </div>

        <!-- Filter Toolbar -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-5 shadow-2xl backdrop-blur-md">
            <form action="{{ route('events.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <!-- Search text -->
                <div class="lg:col-span-2 relative">
                    <div class="absolute inset-y-0 start-0 flex items-center ps-3.5 pointer-events-none text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </div>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Titre, artiste, stade, mot-clé..."
                           class="w-full ps-10 pe-4 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 transition">
                </div>

                <!-- Category -->
                <div>
                    <select name="category" class="w-full px-3 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-slate-300 focus:outline-none focus:border-indigo-500">
                        <option value="">Toutes catégories</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->slug }}" {{ request('category') === $cat->slug ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- City -->
                <div>
                    <select name="city" class="w-full px-3 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-slate-300 focus:outline-none focus:border-indigo-500">
                        <option value="">Toutes les villes</option>
                        @foreach ($cities as $c)
                            <option value="{{ $c }}" {{ request('city') === $c ? 'selected' : '' }}>
                                {{ $c }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Submit & Reset Buttons -->
                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-grow py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs transition flex items-center justify-center gap-1.5 shadow-md shadow-indigo-600/30 cursor-pointer">
                        <i class="fa-solid fa-filter text-[10px]"></i>
                        <span>Filtrer</span>
                    </button>
                    @if (request()->hasAny(['search', 'category', 'city', 'date', 'min_price', 'max_price', 'sort']))
                        <a href="{{ route('events.index') }}" class="p-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white text-xs transition flex items-center justify-center" title="Réinitialiser les filtres">
                            <i class="fa-solid fa-rotate-left"></i>
                        </a>
                    @endif
                </div>
            </form>

            <!-- Secondary Quick Filters (Date & Sorting) -->
            <div class="mt-4 pt-3 border-t border-slate-800/80 flex flex-wrap items-center justify-between gap-3 text-xs">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-slate-400 font-semibold text-[11px] uppercase tracking-wider">Date :</span>
                    <a href="{{ request()->fullUrlWithQuery(['date' => '']) }}" class="px-3 py-1 rounded-xl text-xs font-semibold {{ !request('date') ? 'bg-indigo-600 text-white shadow' : 'bg-slate-950 text-slate-400 hover:text-white' }} transition">Tous</a>
                    <a href="{{ request()->fullUrlWithQuery(['date' => 'today']) }}" class="px-3 py-1 rounded-xl text-xs font-semibold {{ request('date') === 'today' ? 'bg-indigo-600 text-white shadow' : 'bg-slate-950 text-slate-400 hover:text-white' }} transition">Aujourd'hui</a>
                    <a href="{{ request()->fullUrlWithQuery(['date' => 'this_weekend']) }}" class="px-3 py-1 rounded-xl text-xs font-semibold {{ request('date') === 'this_weekend' ? 'bg-indigo-600 text-white shadow' : 'bg-slate-950 text-slate-400 hover:text-white' }} transition">Ce week-end</a>
                    <a href="{{ request()->fullUrlWithQuery(['date' => 'this_month']) }}" class="px-3 py-1 rounded-xl text-xs font-semibold {{ request('date') === 'this_month' ? 'bg-indigo-600 text-white shadow' : 'bg-slate-950 text-slate-400 hover:text-white' }} transition">Ce mois</a>
                </div>

                <div class="flex items-center gap-2">
                    <span class="text-slate-400 font-semibold text-[11px] uppercase tracking-wider">Tri :</span>
                    <select onchange="window.location.href = this.value" class="bg-slate-950 border border-slate-800 rounded-xl px-3 py-1 text-slate-300 text-xs">
                        <option value="{{ request()->fullUrlWithQuery(['sort' => 'date_asc']) }}" {{ request('sort', 'date_asc') === 'date_asc' ? 'selected' : '' }}>Date (plus proche)</option>
                        <option value="{{ request()->fullUrlWithQuery(['sort' => 'date_desc']) }}" {{ request('sort') === 'date_desc' ? 'selected' : '' }}>Date (plus éloignée)</option>
                        <option value="{{ request()->fullUrlWithQuery(['sort' => 'title_asc']) }}" {{ request('sort') === 'title_asc' ? 'selected' : '' }}>Ordre alphabétique</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Events Grid -->
        @if ($events->count() > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($events as $event)
                    <div class="group bg-slate-900 border border-slate-800 rounded-3xl overflow-hidden hover:border-indigo-500/50 transition-all duration-300 flex flex-col shadow-xl glow-hover">
                        <!-- Image Container with Badges -->
                        <div class="relative h-48 overflow-hidden bg-slate-950">
                            <img src="{{ $event->image_url }}" alt="{{ $event->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                            <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/20 to-transparent"></div>

                            <!-- Category Badge -->
                            <div class="absolute top-3 start-3">
                                <span class="px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-slate-950/80 backdrop-blur-md text-indigo-300 border border-indigo-500/30">
                                    {{ $event->category->name }}
                                </span>
                            </div>

                            <!-- Date Badge -->
                            <div class="absolute bottom-3 start-3 flex items-center gap-1.5 text-xs font-semibold text-white bg-slate-900/90 backdrop-blur-md px-3 py-1 rounded-xl border border-slate-800">
                                <i class="fa-regular fa-calendar text-indigo-400"></i>
                                <span>{{ $event->start_time->format('d M Y à H:i') }}</span>
                            </div>
                        </div>

                        <!-- Card Body -->
                        <div class="p-6 flex-grow flex flex-col justify-between space-y-4">
                            <div>
                                <h3 class="font-bold text-white text-base sm:text-lg group-hover:text-indigo-300 transition line-clamp-1">
                                    <a href="{{ route('events.show', $event->slug) }}">{{ $event->title }}</a>
                                </h3>
                                <p class="text-xs text-slate-400 mt-1 flex items-center gap-1.5">
                                    <i class="fa-solid fa-location-dot text-rose-500 text-[11px]"></i>
                                    <span>{{ $event->venue->name }} — {{ $event->venue->city }}</span>
                                </p>
                                <p class="text-xs text-slate-400 mt-3 line-clamp-2 leading-relaxed">
                                    {{ Str::limit(strip_tags($event->description), 110) }}
                                </p>
                            </div>

                            <!-- Pricing & Action -->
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

            <!-- Pagination -->
            <div class="pt-6">
                {{ $events->links() }}
            </div>
        @else
            <!-- Empty State -->
            <div class="bg-slate-900 border border-slate-800 rounded-3xl p-12 text-center max-w-lg mx-auto shadow-2xl">
                <div class="w-16 h-16 rounded-2xl bg-indigo-600/10 text-indigo-400 border border-indigo-500/20 flex items-center justify-center text-2xl mx-auto mb-4">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </div>
                <h3 class="text-lg font-bold text-white">Aucun événement trouvé</h3>
                <p class="text-xs text-slate-400 mt-2 mb-6 leading-relaxed">
                    Aucun événement ne correspond à vos critères de recherche. Essayez d'ajuster vos filtres ou explorez toutes nos catégories.
                </p>
                <a href="{{ route('events.index') }}" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs shadow transition inline-flex items-center gap-2">
                    <i class="fa-solid fa-rotate-left text-[11px]"></i>
                    <span>Afficher tous les événements</span>
                </a>
            </div>
        @endif
    </div>
</div>
@endsection
