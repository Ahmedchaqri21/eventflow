@extends('layouts.app')

@section('title', 'Espace Client — Mes Commandes & Billets')

@section('content')
<div class="py-10 bg-slate-950 min-h-screen">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-800 pb-6">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-indigo-400">Espace Client Personnel</span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-white font-display mt-1">Bonjour, {{ $user->name }} 👋</h1>
                <p class="text-xs text-slate-400">Gérez vos réservations, vos paiements sécurisés et accédez instantanément à vos billets</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('customer.tickets') }}" class="px-4 py-2.5 rounded-xl bg-slate-900 border border-slate-800 text-slate-200 hover:text-white hover:border-slate-700 text-xs font-bold transition flex items-center gap-2">
                    <i class="fa-solid fa-qrcode text-indigo-400"></i>
                    <span>Tous Mes Billets</span>
                </a>
                <a href="{{ route('events.index') }}" class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-semibold text-xs shadow-lg shadow-indigo-600/30 transition inline-flex items-center gap-2">
                    <i class="fa-solid fa-compass text-xs"></i>
                    <span>Catalogue</span>
                </a>
            </div>
        </div>

        <!-- 4 Customer KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="bg-slate-900 border border-slate-800 rounded-3xl p-5 shadow-xl space-y-1.5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Commandes</span>
                    <div class="w-8 h-8 rounded-lg bg-indigo-500/10 text-indigo-400 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-receipt"></i>
                    </div>
                </div>
                <p class="text-2xl font-black text-white font-display">{{ $stats['total_orders'] ?? $reservations->total() }}</p>
                <p class="text-[11px] text-emerald-400 font-semibold">{{ $stats['confirmed_orders'] ?? 0 }} confirmée(s)</p>
            </div>

            <div class="bg-slate-900 border border-emerald-500/20 rounded-3xl p-5 shadow-xl space-y-1.5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-emerald-400 uppercase tracking-wider">Billets Valides</span>
                    <div class="w-8 h-8 rounded-lg bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-ticket"></i>
                    </div>
                </div>
                <p class="text-2xl font-black text-emerald-400 font-display">{{ $stats['tickets_valid'] ?? 0 }}</p>
                <p class="text-[11px] text-slate-400">Prêts pour l'entrée aux salles</p>
            </div>

            <div class="bg-slate-900 border border-slate-800 rounded-3xl p-5 shadow-xl space-y-1.5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Total Dépensé</span>
                    <div class="w-8 h-8 rounded-lg bg-violet-500/10 text-violet-400 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-credit-card"></i>
                    </div>
                </div>
                <p class="text-2xl font-black text-white font-display">
                    {{ number_format($stats['total_spent'] ?? 0, 2) }} <span class="text-xs text-slate-400 font-normal">MAD</span>
                </p>
                <p class="text-[11px] text-slate-500">Paiements 100% sécurisés</p>
            </div>

            <div class="bg-slate-900 border border-slate-800 rounded-3xl p-5 shadow-xl space-y-1.5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Billets Utilisés</span>
                    <div class="w-8 h-8 rounded-lg bg-amber-500/10 text-amber-400 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-check-double"></i>
                    </div>
                </div>
                <p class="text-2xl font-black text-amber-400 font-display">{{ $stats['tickets_used'] ?? 0 }}</p>
                <p class="text-[11px] text-slate-500">Spectacles déjà assistés</p>
            </div>
        </div>

        @if (isset($activeTickets) && $activeTickets->isNotEmpty())
            <!-- Fast Access Section: Active E-Tickets -->
            <div class="bg-gradient-to-r from-indigo-950/40 via-slate-900 to-indigo-950/40 border border-indigo-500/30 rounded-3xl p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-xl bg-indigo-600/20 text-indigo-400 flex items-center justify-center text-sm">
                            <i class="fa-solid fa-bolt"></i>
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-white">Accès Rapide — Vos Prochains Billets d'Événements</h2>
                            <p class="text-[11px] text-slate-400">Présentez directement ces billets à l'entrée</p>
                        </div>
                    </div>
                    <a href="{{ route('customer.tickets') }}" class="text-xs text-indigo-400 hover:text-indigo-300 font-semibold">
                        Tous mes billets ({{ $stats['tickets_total'] ?? $activeTickets->count() }}) →
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    @foreach ($activeTickets as $t)
                        <div class="bg-slate-950 border border-slate-800 hover:border-indigo-500/40 p-4 rounded-2xl space-y-3 transition group">
                            <div class="flex items-start justify-between">
                                <div class="overflow-hidden">
                                    <span class="text-[9px] font-bold uppercase tracking-wider text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded-full border border-emerald-500/20">Valide</span>
                                    <h4 class="text-sm font-bold text-white mt-1 truncate">{{ $t->reservation->event->title ?? 'Événement' }}</h4>
                                    <p class="text-[11px] text-slate-400">{{ $t->reservation->event->start_time->format('d/m/Y à H:i') }}</p>
                                </div>
                                <div class="w-8 h-8 rounded-lg bg-indigo-600/10 text-indigo-400 flex items-center justify-center text-sm flex-shrink-0">
                                    <i class="fa-solid fa-qrcode"></i>
                                </div>
                            </div>

                            <div class="p-2.5 rounded-xl bg-slate-900 border border-slate-800/80 text-[11px] font-mono space-y-0.5">
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Place :</span>
                                    <strong class="text-white font-sans">Rang {{ $t->seat->row_label }}, N°{{ $t->seat->seat_number }}</strong>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-500">N° Billet :</span>
                                    <span class="text-slate-300">{{ $t->ticket_number }}</span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 pt-1">
                                <a href="{{ route('tickets.show', $t->uuid) }}" class="flex-1 py-1.5 px-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold text-center transition flex items-center justify-center gap-1">
                                    <i class="fa-solid fa-qrcode text-[10px]"></i>
                                    <span>QR Code</span>
                                </a>
                                <a href="{{ route('tickets.printable', $t->uuid) }}" target="_blank" class="p-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs transition" title="Imprimer">
                                    <i class="fa-solid fa-print"></i>
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Orders Table -->
        <div class="bg-slate-900 border border-slate-800 rounded-3xl overflow-hidden shadow-xl">
            <div class="p-6 border-b border-slate-800 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-white flex items-center gap-2">
                        <i class="fa-solid fa-receipt text-indigo-400"></i>
                        <span>Historique de Mes Commandes</span>
                    </h3>
                    <p class="text-xs text-slate-400">Toutes vos transactions et réservations avec factures et billets associés</p>
                </div>
                <span class="text-xs text-slate-500 font-mono">{{ $reservations->total() ?? count($orders) }} commande(s)</span>
            </div>

            @if (($reservations->count() ?? count($orders)) === 0)
                <div class="p-12 text-center space-y-4">
                    <div class="w-16 h-16 rounded-2xl bg-slate-800/80 text-slate-500 flex items-center justify-center text-2xl mx-auto">
                        <i class="fa-solid fa-ticket-simple"></i>
                    </div>
                    <h3 class="text-lg font-bold text-white">Aucune réservation pour le moment</h3>
                    <p class="text-sm text-slate-400 max-w-md mx-auto">
                        Parcourez les grands événements sportifs et culturels du moment et réservez vos places sur notre plan interactif !
                    </p>
                    <a href="{{ url('/events') }}" class="px-6 py-3 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-semibold text-xs shadow transition inline-flex items-center gap-2">
                        <i class="fa-solid fa-compass"></i>
                        <span>Découvrir les événements</span>
                    </a>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-950/80 text-slate-400 font-semibold border-b border-slate-800 uppercase tracking-wider text-[10px]">
                            <tr>
                                <th class="py-3.5 px-6">Référence</th>
                                <th class="py-3.5 px-6">Événement</th>
                                <th class="py-3.5 px-6">Date Achat</th>
                                <th class="py-3.5 px-6">Montant</th>
                                <th class="py-3.5 px-6">Statut</th>
                                <th class="py-3.5 px-6 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800">
                            @foreach ($reservations as $res)
                                <tr class="hover:bg-slate-800/40 transition">
                                    <td class="py-4 px-6 font-mono font-bold text-white">
                                        #{{ $res->reference }}
                                    </td>
                                    <td class="py-4 px-6">
                                        <p class="font-bold text-white">{{ $res->event->title ?? 'Événement' }}</p>
                                        <p class="text-[11px] text-slate-400">{{ $res->event->venue->city ?? '' }} — {{ $res->items->count() }} place(s)</p>
                                    </td>
                                    <td class="py-4 px-6 text-slate-400">
                                        {{ $res->created_at->format('d/m/Y H:i') }}
                                    </td>
                                    <td class="py-4 px-6 font-bold text-white font-mono">
                                        {{ number_format($res->total_amount, 2) }} MAD
                                    </td>
                                    <td class="py-4 px-6">
                                        @if ($res->status === 'confirmed')
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">
                                                Confirmée & Payée
                                            </span>
                                        @elseif ($res->status === 'pending')
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-500/20 text-amber-400 border border-amber-500/30">
                                                En attente de paiement
                                            </span>
                                        @elseif ($res->status === 'expired')
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-800 text-slate-400">
                                                Expirée
                                            </span>
                                        @else
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-500/20 text-rose-400">
                                                Annulée
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-4 px-6 text-right space-x-2">
                                        @if ($res->status === 'confirmed')
                                            <a href="{{ route('reservations.confirmation', $res->reference) }}" class="px-3 py-1.5 rounded-lg bg-indigo-600/20 text-indigo-300 hover:bg-indigo-600 hover:text-white font-semibold transition inline-flex items-center gap-1.5">
                                                <i class="fa-solid fa-ticket text-[10px]"></i>
                                                <span>Billets ({{ $res->tickets->count() }})</span>
                                            </a>
                                        @elseif ($res->status === 'pending' && $res->expires_at && $res->expires_at->isFuture())
                                            <a href="{{ route('reservations.pay', $res->reference) }}" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-bold transition inline-flex items-center gap-1">
                                                <i class="fa-solid fa-credit-card text-[10px]"></i>
                                                <span>Régler</span>
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="p-4 border-t border-slate-800">
                    {{ $reservations->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
