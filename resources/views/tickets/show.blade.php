@extends('layouts.app')

@section('title', 'Billet Électronique — ' . $ticket->ticket_number)

@section('content')
<div class="py-12 bg-slate-950 min-h-screen">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

        <!-- Navigation and Actions Bar -->
        <div class="flex items-center justify-between">
            <a href="{{ route('customer.tickets') }}" class="inline-flex items-center gap-2 text-xs font-semibold text-slate-400 hover:text-white transition">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Mes Billets</span>
            </a>

            <div class="flex items-center gap-3">
                <a href="{{ route('tickets.printable', $ticket->uuid) }}" target="_blank" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold transition flex items-center gap-2">
                    <i class="fa-solid fa-file-pdf text-rose-400"></i>
                    <span>Version PDF</span>
                </a>
                <button onclick="window.print()" class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold shadow-lg shadow-indigo-600/30 transition flex items-center gap-2 cursor-pointer glow-hover">
                    <i class="fa-solid fa-print"></i>
                    <span>Imprimer</span>
                </button>
            </div>
        </div>

        <!-- Ticket Card (Boarding Pass Style) -->
        <div class="bg-gradient-to-b from-slate-900 to-slate-950 border border-slate-800 rounded-3xl overflow-hidden shadow-2xl relative">

            <!-- Top Event Hero Banner -->
            <div class="relative h-48 bg-slate-800 overflow-hidden">
                <img src="{{ $event->image_url }}" alt="{{ $event->title }}" class="w-full h-full object-cover opacity-35">
                <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/70 to-transparent"></div>

                <div class="absolute bottom-4 left-6 right-6 flex items-end justify-between">
                    <div>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-indigo-500/20 text-indigo-300 border border-indigo-500/30">
                            {{ $event->category->name }}
                        </span>
                        <h1 class="text-xl sm:text-2xl font-black text-white font-display mt-1">{{ $event->title }}</h1>
                        <p class="text-xs text-slate-300 flex items-center gap-1.5 mt-0.5">
                            <i class="fa-solid fa-location-dot text-rose-500"></i>
                            <span>{{ $venue->name }} — {{ $venue->city }}</span>
                        </p>
                    </div>

                    <!-- Status Pill -->
                    <div>
                        @if ($ticket->isIssued())
                            <span class="px-3.5 py-1.5 rounded-full text-xs font-extrabold bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 flex items-center gap-1.5 shadow-sm">
                                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                                VALIDE
                            </span>
                        @elseif ($ticket->isCheckedIn())
                            <span class="px-3.5 py-1.5 rounded-full text-xs font-extrabold bg-amber-500/20 text-amber-400 border border-amber-500/30 flex items-center gap-1.5">
                                <i class="fa-solid fa-circle-check"></i>
                                DÉJÀ UTILISÉ
                            </span>
                        @else
                            <span class="px-3.5 py-1.5 rounded-full text-xs font-extrabold bg-rose-500/20 text-rose-400 border border-rose-500/30">
                                RÉVOQUÉ
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Body of the Ticket -->
            <div class="p-6 sm:p-8 space-y-6">
                <!-- Info Grid -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 p-4 rounded-2xl bg-slate-900/90 border border-slate-800 text-xs shadow-inner">
                    <div>
                        <span class="text-slate-500 block text-[10px] uppercase font-bold tracking-wider">Date & Heure</span>
                        <span class="font-bold text-white text-sm block mt-0.5">{{ $event->start_time->format('d/m/Y') }}</span>
                        <span class="text-slate-400 text-xs">{{ $event->start_time->format('H:i') }}</span>
                    </div>

                    <div>
                        <span class="text-slate-500 block text-[10px] uppercase font-bold tracking-wider">Zone / Section</span>
                        <span class="font-bold text-indigo-400 text-sm block mt-0.5">{{ $section->name }}</span>
                        <span class="text-slate-400 text-xs">{{ number_format($section->price, 2) }} MAD</span>
                    </div>

                    <div>
                        <span class="text-slate-500 block text-[10px] uppercase font-bold tracking-wider">Siège Réservé</span>
                        <span class="font-bold text-white text-sm block mt-0.5">Rang {{ $seat->row_label }}</span>
                        <span class="text-slate-300 font-semibold text-xs">Place N° {{ $seat->seat_number }}</span>
                    </div>

                    <div>
                        <span class="text-slate-500 block text-[10px] uppercase font-bold tracking-wider">Bénéficiaire</span>
                        <span class="font-bold text-white text-sm block mt-0.5 truncate">{{ $ticket->reservation->user->name }}</span>
                        <span class="text-slate-400 text-xs truncate">{{ $ticket->reservation->user->email }}</span>
                    </div>
                </div>

                <!-- Perforated Tear Line Decorator -->
                <div class="relative flex items-center justify-between py-2">
                    <div class="w-6 h-6 rounded-full bg-slate-950 -ml-9 sm:-ml-11 border-r border-slate-800"></div>
                    <div class="flex-grow border-b-2 border-dashed border-slate-800 mx-2"></div>
                    <div class="w-6 h-6 rounded-full bg-slate-950 -mr-9 sm:-mr-11 border-l border-slate-800"></div>
                </div>

                <!-- QR Code & Anti-Fraud Cryptographic Verification Box -->
                <div class="flex flex-col sm:flex-row items-center justify-between gap-6 p-6 rounded-2xl bg-slate-950 border border-slate-800 shadow-inner">
                    <!-- Inline High-Precision Vector SVG QR Code -->
                    <div class="p-3.5 bg-white rounded-2xl shadow-2xl flex-shrink-0 flex items-center justify-center">
                        <div class="w-48 h-48 max-w-full">
                            {!! $qrCodeSvg !!}
                        </div>
                    </div>

                    <!-- Security Details -->
                    <div class="space-y-3 text-xs w-full">
                        <div class="flex items-center gap-2 text-indigo-400 font-bold text-sm">
                            <i class="fa-solid fa-fingerprint"></i>
                            <span>Sécurité Cryptographique Infalsifiable</span>
                        </div>
                        <p class="text-slate-400 text-[11px] leading-relaxed">
                            Ce QR code renferme une signature numérique calculée selon le standard <strong>HMAC-SHA256</strong>. Toute tentative d'altération de l'identifiant, du siège ou du numéro invalide immédiatement le billet à l'entrée.
                        </p>

                        <div class="space-y-1.5 font-mono text-[11px] bg-slate-900/80 p-3 rounded-xl border border-slate-800/80">
                            <div class="flex justify-between">
                                <span class="text-slate-500">N° Billet :</span>
                                <span class="text-white font-bold">{{ $ticket->ticket_number }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-500">Identifiant UUID :</span>
                                <span class="text-slate-400 text-[10px]">{{ $ticket->uuid }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-500">Empreinte HMAC :</span>
                                <span class="text-emerald-400 text-[10px] truncate max-w-[180px]">{{ substr($ticket->hmac_signature, 0, 24) }}...</span>
                            </div>
                        </div>

                        <div class="text-[10px] text-slate-500 flex items-center gap-1.5">
                            <i class="fa-solid fa-circle-check text-emerald-500"></i>
                            <span>Billet unique à usage strict : scan d'entrée unique par organisateur certifié.</span>
                        </div>
                    </div>
                </div>

                @if ($ticket->isCheckedIn())
                    <div class="p-3.5 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-300 text-xs flex items-center gap-2.5">
                        <i class="fa-solid fa-triangle-exclamation text-base"></i>
                        <span>
                            Ce billet a été validé à l'entrée le <strong>{{ $ticket->checked_in_at->format('d/m/Y à H:i:s') }}</strong>.
                        </span>
                    </div>
                @endif
            </div>

            <!-- Footer bar -->
            <div class="px-6 py-4 bg-slate-950/80 border-t border-slate-800 text-[11px] text-slate-500 flex flex-col sm:flex-row items-center justify-between gap-2">
                <span>EventFlow © {{ date('Y') }} — Billet nominatif et non transférable.</span>
                <span>Réf. Commande : #{{ $ticket->reservation->reference }}</span>
            </div>
        </div>

    </div>
</div>
@endsection