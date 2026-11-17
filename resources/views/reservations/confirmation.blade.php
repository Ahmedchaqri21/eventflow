@extends('layouts.app')

@section('title', 'Confirmation de Commande — ' . $reservation->reference)

@section('content')
<div class="py-12 bg-slate-950 min-h-screen">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

        <!-- 4-Step Checkout Stepper (Completed) -->
        <div class="p-4 rounded-2xl bg-slate-900/80 border border-slate-800 backdrop-blur-md">
            <div class="grid grid-cols-4 text-center text-xs">
                <!-- Step 1 -->
                <div class="flex flex-col items-center gap-1.5 text-emerald-400">
                    <div class="w-8 h-8 rounded-full bg-emerald-500/20 border border-emerald-500/40 flex items-center justify-center font-bold text-xs">
                        <i class="fa-solid fa-check text-[10px]"></i>
                    </div>
                    <span class="font-semibold hidden sm:inline">1. Places</span>
                </div>
                <!-- Step 2 -->
                <div class="flex flex-col items-center gap-1.5 text-emerald-400">
                    <div class="w-8 h-8 rounded-full bg-emerald-500/20 border border-emerald-500/40 flex items-center justify-center font-bold text-xs">
                        <i class="fa-solid fa-check text-[10px]"></i>
                    </div>
                    <span class="font-semibold hidden sm:inline">2. Récapitulatif</span>
                </div>
                <!-- Step 3 -->
                <div class="flex flex-col items-center gap-1.5 text-emerald-400">
                    <div class="w-8 h-8 rounded-full bg-emerald-500/20 border border-emerald-500/40 flex items-center justify-center font-bold text-xs">
                        <i class="fa-solid fa-check text-[10px]"></i>
                    </div>
                    <span class="font-semibold hidden sm:inline">3. Paiement</span>
                </div>
                <!-- Step 4 (Active / Confirmed) -->
                <div class="flex flex-col items-center gap-1.5 text-emerald-400">
                    <div class="w-8 h-8 rounded-full bg-emerald-500 text-white shadow-lg shadow-emerald-500/40 flex items-center justify-center font-bold text-xs ring-4 ring-emerald-500/20">
                        <i class="fa-solid fa-check text-xs"></i>
                    </div>
                    <span class="font-extrabold hidden sm:inline">4. Billetterie Émise</span>
                </div>
            </div>
        </div>

        <!-- Success Banner -->
        <div class="bg-gradient-to-br from-emerald-950/70 via-slate-900 to-indigo-950/60 border border-emerald-500/40 rounded-3xl p-8 sm:p-10 text-center space-y-4 shadow-2xl relative overflow-hidden">
            <div class="w-20 h-20 mx-auto rounded-3xl bg-emerald-500/20 text-emerald-400 border border-emerald-500/40 flex items-center justify-center text-4xl shadow-inner">
                <i class="fa-solid fa-check"></i>
            </div>

            <div class="space-y-1.5">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-400 flex items-center justify-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                    Paiement Confirmé avec Succès
                </span>
                <h1 class="text-2xl sm:text-4xl font-extrabold text-white font-display">Félicitations pour votre réservation !</h1>
                <p class="text-sm text-slate-300 max-w-xl mx-auto leading-relaxed">
                    Votre transaction a été validée et vos billets électroniques sécurisés par signature cryptographique HMAC-SHA256 sont prêts.
                </p>
            </div>

            <div class="flex flex-wrap items-center justify-center gap-3 pt-3 text-xs">
                <span class="px-4 py-2 rounded-xl bg-slate-950/80 border border-slate-800 text-slate-300">
                    Commande : <strong class="text-white font-mono">#{{ $reservation->reference }}</strong>
                </span>
                <span class="px-4 py-2 rounded-xl bg-slate-950/80 border border-slate-800 text-slate-300">
                    Transaction : <strong class="text-white font-mono">{{ $payment->transaction_reference ?? 'tx_confirmed' }}</strong>
                </span>
                <span class="px-4 py-2 rounded-xl bg-slate-950/80 border border-slate-800 text-slate-300">
                    Montant réglé : <strong class="text-emerald-400 font-extrabold">{{ number_format($reservation->total_amount, 2) }} MAD</strong>
                </span>
            </div>
        </div>

        <!-- Tickets Issued Section -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 sm:p-8 space-y-6 shadow-xl">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-800 pb-5">
                <div>
                    <h2 class="text-lg font-bold text-white flex items-center gap-2">
                        <i class="fa-solid fa-ticket-simple text-indigo-400"></i>
                        <span>Vos Billets Électroniques ({{ $tickets->count() }})</span>
                    </h2>
                    <p class="text-xs text-slate-400">Chaque billet contient un QR code unique infalsifiable à présenter lors du contrôle d'accès.</p>
                </div>
                <a href="{{ route('customer.tickets') }}" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold transition flex items-center gap-2 self-start sm:self-auto">
                    <i class="fa-solid fa-folder-open text-indigo-400"></i>
                    <span>Espace Billetterie</span>
                </a>
            </div>

            <!-- Tickets List -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach ($tickets as $ticket)
                    <div class="bg-slate-950 border border-slate-800 hover:border-indigo-500/40 rounded-2xl p-5 space-y-4 transition group shadow-md">
                        <div class="flex items-start justify-between">
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
                                    {{ $ticket->status === 'issued' ? 'Billet Valide' : 'Utilisé' }}
                                </span>
                                <h3 class="text-sm font-bold text-white mt-1.5">{{ $event->title }}</h3>
                                <p class="text-xs text-slate-400">{{ $event->venue->name }} — {{ $event->start_time->format('d/m/Y H:i') }}</p>
                            </div>
                            <div class="w-10 h-10 rounded-xl bg-indigo-600/10 text-indigo-400 border border-indigo-500/20 flex items-center justify-center text-lg flex-shrink-0">
                                <i class="fa-solid fa-qrcode"></i>
                            </div>
                        </div>

                        <div class="p-3 rounded-xl bg-slate-900/80 border border-slate-800 text-xs space-y-1.5">
                            <div class="flex justify-between">
                                <span class="text-slate-400">Place assise :</span>
                                <span class="font-bold text-white">Rang {{ $ticket->seat->row_label }} — Place N°{{ $ticket->seat->seat_number }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-400">Catégorie :</span>
                                <span class="font-semibold text-indigo-300">{{ $ticket->seat->section->name }}</span>
                            </div>
                            <div class="flex justify-between pt-1 border-t border-slate-800/80 font-mono text-[11px]">
                                <span class="text-slate-500">N° Billet :</span>
                                <span class="text-slate-300">{{ $ticket->ticket_number }}</span>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 pt-1">
                            <a href="{{ route('tickets.show', $ticket->uuid) }}" class="flex-1 py-2.5 px-3 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold text-center transition flex items-center justify-center gap-1.5 shadow-lg shadow-indigo-600/20">
                                <i class="fa-solid fa-eye text-[11px]"></i>
                                <span>Afficher Billet</span>
                            </a>
                            <a href="{{ route('tickets.printable', $ticket->uuid) }}" target="_blank" class="py-2.5 px-3.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold transition flex items-center justify-center gap-1.5" title="Imprimer ou enregistrer en PDF">
                                <i class="fa-solid fa-print text-xs"></i>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Event Details Recap & Actions -->
        <div class="flex flex-col sm:flex-row items-center justify-between gap-4 p-6 rounded-2xl bg-slate-900/80 border border-slate-800 shadow-xl">
            <div class="flex items-center gap-3">
                <i class="fa-solid fa-circle-info text-indigo-400 text-xl flex-shrink-0"></i>
                <p class="text-xs text-slate-400">
                    Un récapitulatif complet est sauvegardé dans votre espace client. Vous pouvez présenter vos billets directement sur smartphone ou sous forme imprimée.
                </p>
            </div>
            <div class="flex items-center gap-3 flex-shrink-0">
                <a href="{{ route('events.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold transition">
                    Catalogue
                </a>
                <a href="{{ route('customer.orders') }}" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold transition">
                    Mes commandes
                </a>
            </div>
        </div>

    </div>
</div>
@endsection