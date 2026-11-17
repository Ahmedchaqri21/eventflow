@extends('layouts.app')

@section('title', 'Mes Événements — Espace Organisateur')

@section('content')
<div class="py-10 bg-slate-950">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-800 pb-6">
            <div>
                <a href="{{ route('organizer.dashboard') }}" class="text-xs text-indigo-400 hover:text-indigo-300 transition flex items-center gap-1 mb-1">
                    <i class="fa-solid fa-arrow-left text-[10px]"></i> Retour au tableau de bord
                </a>
                <h1 class="text-3xl font-extrabold text-white font-display">Gestion de Mes Événements</h1>
                <p class="text-sm text-slate-400">Consultez, modifiez et pilotez la mise en vente de vos événements</p>
            </div>
            <div>
                <a href="{{ route('organizer.events.create') }}" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-semibold text-sm shadow-lg shadow-indigo-600/30 transition inline-flex items-center gap-2">
                    <i class="fa-solid fa-plus text-xs"></i>
                    <span>Créer un Événement</span>
                </a>
            </div>
        </div>

        <!-- Metric Filters -->
        <div class="flex items-center gap-3 text-xs">
            <a href="{{ route('organizer.events.index') }}" class="px-3.5 py-1.5 rounded-xl font-semibold transition {{ !request('status') ? 'bg-indigo-600 text-white shadow' : 'bg-slate-900 border border-slate-800 text-slate-400 hover:text-white' }}">
                Tous ({{ $totalCount }})
            </a>
            <a href="{{ route('organizer.events.index', ['status' => 'published']) }}" class="px-3.5 py-1.5 rounded-xl font-semibold transition {{ request('status') === 'published' ? 'bg-emerald-600 text-white shadow' : 'bg-slate-900 border border-slate-800 text-slate-400 hover:text-white' }}">
                Publiés ({{ $publishedCount }})
            </a>
            <a href="{{ route('organizer.events.index', ['status' => 'draft']) }}" class="px-3.5 py-1.5 rounded-xl font-semibold transition {{ request('status') === 'draft' ? 'bg-amber-600 text-white shadow' : 'bg-slate-900 border border-slate-800 text-slate-400 hover:text-white' }}">
                Brouillons ({{ $draftCount }})
            </a>
        </div>

        <!-- Events Table -->
        <div class="bg-slate-900 border border-slate-800 rounded-3xl overflow-hidden shadow-2xl">
            @if ($events->count() > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-300">
                        <thead class="bg-slate-950/80 text-xs uppercase text-slate-400 border-b border-slate-800">
                            <tr>
                                <th class="px-6 py-4">Événement</th>
                                <th class="px-6 py-4">Catégorie & Lieu</th>
                                <th class="px-6 py-4">Date & Heure</th>
                                <th class="px-6 py-4">Capacité Sièges</th>
                                <th class="px-6 py-4">Statut</th>
                                <th class="px-6 py-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/60">
                            @foreach ($events as $event)
                                <tr class="hover:bg-slate-800/40 transition">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <img src="{{ $event->image_url }}" alt="" class="w-12 h-12 rounded-xl object-cover border border-slate-800">
                                            <div>
                                                <a href="{{ route('events.show', $event->slug) }}" class="font-bold text-white hover:text-indigo-400 transition">
                                                    {{ $event->title }}
                                                </a>
                                                <p class="text-xs text-slate-500 font-mono">{{ $event->slug }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-xs">
                                        <span class="font-semibold text-slate-200">{{ $event->category->name }}</span>
                                        <p class="text-slate-400">{{ $event->venue->name }} ({{ $event->venue->city }})</p>
                                    </td>
                                    <td class="px-6 py-4 text-xs">
                                        <p class="font-semibold text-white">{{ $event->start_time->format('d/m/Y') }}</p>
                                        <p class="text-slate-400">{{ $event->start_time->format('H:i') }}</p>
                                    </td>
                                    <td class="px-6 py-4 text-xs">
                                        <span class="font-bold text-white">{{ $event->seats()->count() }} places</span>
                                        <span class="text-slate-500 block">({{ $event->sections()->count() }} zones)</span>
                                    </td>
                                    <td class="px-6 py-4 text-xs">
                                        @if ($event->status === 'published')
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full font-bold uppercase text-[10px] bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span> Publié
                                            </span>
                                        @elseif ($event->status === 'draft')
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full font-bold uppercase text-[10px] bg-amber-500/10 text-amber-400 border border-amber-500/30">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span> Brouillon
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full font-bold uppercase text-[10px] bg-slate-800 text-slate-400">
                                                {{ strtoupper($event->status) }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-right text-xs">
                                        <div class="flex items-center justify-end gap-2">
                                            <!-- Toggle publish -->
                                            <form action="{{ route('organizer.events.toggle-status', $event->id) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="p-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white transition" title="{{ $event->status === 'published' ? 'Dépublier' : 'Publier' }}">
                                                    <i class="fa-solid {{ $event->status === 'published' ? 'fa-eye-slash text-amber-400' : 'fa-eye text-emerald-400' }}"></i>
                                                </button>
                                            </form>

                                            <!-- Edit -->
                                            <a href="{{ route('organizer.events.edit', $event->id) }}" class="p-2 rounded-xl bg-slate-800 hover:bg-indigo-600 text-slate-300 hover:text-white transition" title="Modifier">
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </a>

                                            <!-- Delete -->
                                            <form action="{{ route('organizer.events.destroy', $event->id) }}" method="POST" onsubmit="return confirm('Confirmez-vous la suppression de cet événement ?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="p-2 rounded-xl bg-slate-800 hover:bg-rose-600 text-slate-400 hover:text-white transition" title="Supprimer">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="p-6 border-t border-slate-800">
                    {{ $events->links() }}
                </div>
            @else
                <div class="p-12 text-center text-slate-400">
                    <div class="w-16 h-16 rounded-2xl bg-slate-800/80 text-slate-500 flex items-center justify-center text-2xl mx-auto mb-4">
                        <i class="fa-solid fa-calendar-xmark"></i>
                    </div>
                    <h3 class="text-lg font-bold text-white">Aucun événement enregistré</h3>
                    <p class="text-xs text-slate-400 mt-2 mb-6">Créez votre premier événement dès maintenant.</p>
                    <a href="{{ route('organizer.events.create') }}" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-semibold text-xs shadow transition inline-flex items-center gap-2">
                        <i class="fa-solid fa-plus text-[10px]"></i>
                        <span>Créer un événement</span>
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
