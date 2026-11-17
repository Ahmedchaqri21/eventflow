@extends('layouts.app')

@section('title', 'Mes Billets Électroniques — Espace Client')

@section('content')
<div class="py-10 bg-slate-950 min-h-screen">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-800 pb-6">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-indigo-400">Espace Client</span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-white font-display mt-0.5">Mes Billets d'Événements</h1>
                <p class="text-xs text-slate-400">Retrouvez tous vos billets électroniques sécurisés et prêts pour le contrôle d'accès.</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('customer.orders') }}" class="px-4 py-2 rounded-xl bg-slate-900 border border-slate-800 text-slate-300 text-xs font-semibold hover:text-white hover:border-slate-700 transition flex items-center gap-2">
                    <i class="fa-solid fa-receipt text-indigo-400"></i>
                    <span>Mes Commandes</span>
                </a>
                <a href="{{ route('events.index') }}" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold shadow-lg shadow-indigo-600/30 transition flex items-center gap-2">
                    <i class="fa-solid fa-plus text-xs"></i>
                    <span>Réserver un événement</span>
                </a>
            </div>
        </div>

        @if ($tickets->isEmpty())
            <!-- Empty state -->
            <div class="bg-slate-900 border border-slate-800 rounded-3xl p-12 text-center space-y-4 shadow-xl">
                <div class="w-16 h-16 mx-auto rounded-2xl bg-indigo-600/10 text-indigo-400 border border-indigo-500/20 flex items-center justify-center text-3xl">
                    <i class="fa-solid fa-ticket"></i>
                </div>
                <h3 class="text-lg font-bold text-white">Aucun billet électronique trouvé</h3>
                <p class="text-xs text-slate-400 max-w-md mx-auto">
                    Vous n'avez pas encore de billets confirmés. Explorez notre catalogue culturel et sportif pour réserver vos premières places !
                </p>
                <div class="pt-2">
                    <a href="{{ route('events.index') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold shadow-lg shadow-indigo-600/20 transition">
                        <i class="fa-solid fa-compass"></i>
                        <span>Explorer le Catalogue</span>
                    </a>
                </div>
            </div>
        @else
            <!-- Tickets Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($tickets as $ticket)
                    @php
                        $event = $ticket->reservation->event;
                        $seat = $ticket->seat;
                        $section = $ticket->seat->section;
                    @endphp
                    <div class="bg-slate-900 border border-slate-800 hover:border-indigo-500/40 rounded-3xl overflow-hidden shadow-xl transition flex flex-col group">
                        <!-- Image Banner -->
                        <div class="relative h-32 bg-slate-800 overflow-hidden">
                            <img src="{{ $event->image_url }}" alt="" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 opacity-60">
                            <div class="absolute inset-0 bg-gradient-to-t from-slate-900 via-transparent to-transparent"></div>

                            <div class="absolute top-3 right-3">
                                @if ($ticket->status === 'issued')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-emerald-500/90 text-white shadow-lg">
                                        Valide
                                    </span>
                                @elseif ($ticket->status === 'checked_in')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-amber-500/90 text-white shadow-lg">
                                        Scanné
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-rose-500/90 text-white shadow-lg">
                                        Révoqué
                                    </span>
                                @endif
                            </div>

                            <div class="absolute bottom-2 left-4">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-300">
                                    {{ $event->category->name }}
                                </span>
                            </div>
                        </div>

                        <!-- Ticket Body -->
                        <div class="p-5 flex-grow space-y-4 flex flex-col justify-between">
                            <div>
                                <h3 class="text-base font-bold text-white leading-snug line-clamp-1">{{ $event->title }}</h3>
                                <p class="text-xs text-slate-400 mt-1 flex items-center gap-1.5">
                                    <i class="fa-regular fa-calendar text-indigo-400"></i>
                                    <span>{{ $event->start_time->format('d/m/Y à H:i') }}</span>
                                </p>
                                <p class="text-xs text-slate-400 flex items-center gap-1.5 mt-0.5">
                                    <i class="fa-solid fa-location-dot text-rose-500 text-[11px]"></i>
                                    <span class="truncate">{{ $event->venue->name }} — {{ $event->venue->city }}</span>
                                </p>
                            </div>

                            <!-- Seat Details Box -->
                            <div class="p-3 rounded-2xl bg-slate-950 border border-slate-800 text-xs space-y-1.5 font-mono">
                                <div class="flex justify-between items-center">
                                    <span class="text-slate-500">Zone :</span>
                                    <span class="text-indigo-400 font-bold font-sans">{{ $section->name }}</span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-slate-500">Place :</span>
                                    <span class="text-white font-bold font-sans">Rang {{ $seat->row_label }}, N°{{ $seat->seat_number }}</span>
                                </div>
                                <div class="flex justify-between items-center pt-1 border-t border-slate-800/80 text-[11px]">
                                    <span class="text-slate-600">N° :</span>
                                    <span class="text-slate-400">{{ $ticket->ticket_number }}</span>
                                </div>
                            </div>

                            <!-- Actions -->
                            <div class="flex items-center gap-2 pt-2">
                                <a href="{{ route('tickets.show', $ticket->uuid) }}" class="flex-1 py-2.5 px-3 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold text-center transition flex items-center justify-center gap-1.5 shadow-md shadow-indigo-600/20">
                                    <i class="fa-solid fa-qrcode text-xs"></i>
                                    <span>Afficher QR Code</span>
                                </a>
                                <a href="{{ route('tickets.printable', $ticket->uuid) }}" target="_blank" class="py-2.5 px-3 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold transition flex items-center justify-center gap-1" title="Imprimer ou enregistrer en PDF">
                                    <i class="fa-solid fa-print"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="pt-4">
                {{ $tickets->links() }}
            </div>
        @endif

    </div>
</div>
@endsection
