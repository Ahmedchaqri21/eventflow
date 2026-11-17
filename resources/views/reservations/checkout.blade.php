@extends('layouts.app')

@section('title', 'Finaliser ma réservation — ' . $reservation->reference)

@section('content')
<div class="py-10 bg-slate-950 min-h-screen">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

        <!-- 4-Step Checkout Stepper -->
        <div class="p-4 rounded-2xl bg-slate-900/80 border border-slate-800 backdrop-blur-md">
            <div class="grid grid-cols-4 text-center text-xs">
                <!-- Step 1 -->
                <div class="flex flex-col items-center gap-1.5 text-emerald-400">
                    <div class="w-8 h-8 rounded-full bg-emerald-500/20 border border-emerald-500/40 flex items-center justify-center font-bold text-xs">
                        <i class="fa-solid fa-check text-[10px]"></i>
                    </div>
                    <span class="font-semibold hidden sm:inline">1. Choix des places</span>
                    <span class="font-semibold sm:hidden text-[10px]">Places</span>
                </div>
                <!-- Step 2 (Active) -->
                <div class="flex flex-col items-center gap-1.5 text-indigo-400">
                    <div class="w-8 h-8 rounded-full bg-indigo-600 text-white shadow-lg shadow-indigo-600/40 flex items-center justify-center font-bold text-xs ring-4 ring-indigo-500/20">
                        2
                    </div>
                    <span class="font-extrabold hidden sm:inline">2. Récapitulatif</span>
                    <span class="font-extrabold sm:hidden text-[10px]">Détails</span>
                </div>
                <!-- Step 3 -->
                <div class="flex flex-col items-center gap-1.5 text-slate-500">
                    <div class="w-8 h-8 rounded-full bg-slate-950 border border-slate-800 flex items-center justify-center font-bold text-xs">
                        3
                    </div>
                    <span class="hidden sm:inline">3. Paiement</span>
                    <span class="sm:hidden text-[10px]">Paiement</span>
                </div>
                <!-- Step 4 -->
                <div class="flex flex-col items-center gap-1.5 text-slate-500">
                    <div class="w-8 h-8 rounded-full bg-slate-950 border border-slate-800 flex items-center justify-center font-bold text-xs">
                        4
                    </div>
                    <span class="hidden sm:inline">4. Billetterie</span>
                    <span class="sm:hidden text-[10px]">Billets</span>
                </div>
            </div>
        </div>

        <!-- Top Status Alert with 10-Minute Countdown -->
        <div class="bg-gradient-to-r from-indigo-950/80 via-slate-900 to-indigo-950/80 border border-indigo-500/30 rounded-3xl p-6 sm:p-7 shadow-2xl backdrop-blur-md flex flex-col sm:flex-row sm:items-center sm:justify-between gap-6">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 rounded-2xl bg-indigo-600/20 text-indigo-400 border border-indigo-500/30 flex items-center justify-center text-2xl shadow-inner flex-shrink-0">
                    <i class="fa-solid fa-lock"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-emerald-400 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                            Places Bloquées Exclusivement Pour Vous
                        </span>
                    </div>
                    <h2 class="text-xl sm:text-2xl font-bold text-white font-display mt-0.5">Commande #{{ $reservation->reference }}</h2>
                    <p class="text-xs text-slate-400 mt-0.5">Vos places sont temporairement réservées. Veuillez régler avant l'expiration du décompte.</p>
                </div>
            </div>

            <!-- Live Countdown Display -->
            <div class="flex items-center gap-3 bg-slate-950/90 border border-slate-800 px-5 py-3 rounded-2xl self-start sm:self-auto shadow-inner">
                <i class="fa-regular fa-clock text-indigo-400 text-lg"></i>
                <div>
                    <span class="text-[10px] text-slate-400 uppercase tracking-wider block">Temps restant</span>
                    <span id="countdown-timer" class="text-2xl font-black font-mono tracking-wider text-white">10:00</span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <!-- Left 7 Cols : Event & Seat Breakdown -->
            <div class="lg:col-span-7 space-y-6">
                <!-- Event Card -->
                <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 space-y-4 shadow-xl">
                    <h3 class="text-base font-bold text-white flex items-center gap-2 border-b border-slate-800 pb-3">
                        <i class="fa-solid fa-calendar-check text-indigo-400 text-sm"></i>
                        <span>Détails de l'événement</span>
                    </h3>

                    <div class="flex gap-4 items-center">
                        <img src="{{ $event->image_url }}" alt="{{ $event->title }}" class="w-20 h-20 rounded-2xl object-cover border border-slate-800 flex-shrink-0">
                        <div class="space-y-1 overflow-hidden">
                            <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-indigo-500/20 text-indigo-300">
                                {{ $event->category->name }}
                            </span>
                            <h4 class="font-bold text-white text-base leading-snug truncate">{{ $event->title }}</h4>
                            <p class="text-xs text-slate-400 flex items-center gap-1.5">
                                <i class="fa-regular fa-calendar text-indigo-400"></i>
                                <span>{{ $event->start_time->format('l d F Y à H:i') }}</span>
                            </p>
                            <p class="text-xs text-slate-400 flex items-center gap-1.5">
                                <i class="fa-solid fa-location-dot text-rose-500"></i>
                                <span>{{ $event->venue->name }} — {{ $event->venue->city }}</span>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Seats Items Table -->
                <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 space-y-4 shadow-xl">
                    <h3 class="text-base font-bold text-white flex items-center justify-between border-b border-slate-800 pb-3">
                        <span class="flex items-center gap-2">
                            <i class="fa-solid fa-ticket text-indigo-400 text-sm"></i>
                            <span>Places réservées</span>
                        </span>
                        <span class="text-xs font-semibold text-slate-400 font-mono">{{ $items->count() }} place(s)</span>
                    </h3>

                    <div class="space-y-2.5">
                        @foreach ($items as $item)
                            <div class="flex items-center justify-between p-3.5 rounded-2xl bg-slate-950/80 border border-slate-800/80 text-xs">
                                <div class="flex items-center gap-3">
                                    <span class="w-3.5 h-3.5 rounded-full shadow-sm" style="background-color: {{ $item->seat->section->color_code }};"></span>
                                    <div>
                                        <p class="font-bold text-white">Rang {{ $item->seat->row_label }} — Place N°{{ $item->seat->seat_number }}</p>
                                        <p class="text-slate-500">{{ $item->seat->section->name }}</p>
                                    </div>
                                </div>
                                <span class="font-extrabold text-white text-sm font-display">
                                    {{ number_format($item->unit_price, 2) }} <span class="text-xs text-slate-400 font-normal">MAD</span>
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Right 5 Cols : Order Summary & Actions -->
            <div class="lg:col-span-5 space-y-6">
                <!-- Recap Card -->
                <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 sm:p-7 space-y-6 shadow-xl">
                    <h3 class="text-base font-bold text-white border-b border-slate-800 pb-3 flex items-center gap-2">
                        <i class="fa-solid fa-receipt text-indigo-400 text-sm"></i>
                        <span>Récapitulatif Financier</span>
                    </h3>

                    <div class="space-y-3.5 text-xs">
                        <div class="flex justify-between text-slate-400">
                            <span>Sous-total places ({{ $items->count() }})</span>
                            <span class="font-bold text-slate-200">{{ number_format($reservation->total_amount, 2) }} MAD</span>
                        </div>
                        <div class="flex justify-between text-slate-400">
                            <span>Frais de réservation</span>
                            <span class="font-bold text-emerald-400">0.00 MAD (Offerts)</span>
                        </div>
                        <div class="flex justify-between text-slate-400">
                            <span>Billet électronique sécurisé QR</span>
                            <span class="font-bold text-emerald-400">Inclus</span>
                        </div>
                        <div class="pt-4 border-t border-slate-800 flex justify-between items-baseline">
                            <span class="text-sm font-bold text-white">Total TTC</span>
                            <span class="text-2xl sm:text-3xl font-black text-indigo-400 font-display">
                                {{ number_format($reservation->total_amount, 2) }} <span class="text-xs text-slate-400 font-normal">MAD</span>
                            </span>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="space-y-3 pt-2">
                        <!-- Proceed to Payment -->
                        <a href="{{ route('reservations.pay', $reservation->reference) }}" class="w-full py-4 px-4 rounded-2xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-sm shadow-xl shadow-indigo-600/30 hover:shadow-indigo-600/50 transition flex items-center justify-center gap-2 glow-hover">
                            <i class="fa-solid fa-credit-card text-xs"></i>
                            <span>Procéder au Paiement Sécurisé</span>
                            <i class="fa-solid fa-arrow-right text-xs"></i>
                        </a>

                        <!-- Cancel and release seats -->
                        <form action="{{ route('reservations.cancel', $reservation->reference) }}" method="POST" onsubmit="return confirm('Confirmez-vous l\'annulation de cette réservation ? Vos places seront immédiatement remises en vente.');">
                            @csrf
                            <button type="submit" class="w-full py-3 px-4 rounded-xl bg-slate-950 hover:bg-rose-500/10 text-slate-400 hover:text-rose-400 border border-slate-800 text-xs font-semibold transition flex items-center justify-center gap-1.5 cursor-pointer">
                                <i class="fa-solid fa-xmark text-[10px]"></i>
                                <span>Annuler et libérer mes places</span>
                            </button>
                        </form>
                    </div>

                    <div class="text-[11px] text-slate-500 text-center space-y-1.5 pt-2 border-t border-slate-800/80">
                        <p class="flex items-center justify-center gap-1.5 text-emerald-400 font-medium">
                            <i class="fa-solid fa-shield-halved text-xs"></i>
                            <span>Transaction 100% sécurisée & cryptée</span>
                        </p>
                        <p>Idempotence garantie : aucun risque de double débit.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    let remainingSeconds = {{ $remainingSeconds }};
    const timerElement = document.getElementById('countdown-timer');

    function updateCountdown() {
        if (remainingSeconds <= 0) {
            timerElement.innerText = "00:00";
            timerElement.classList.add('text-rose-500');
            alert("Votre délai de réservation de 10 minutes a expiré. Vos places ont été remises en vente.");
            window.location.href = "{{ route('events.seats', $event->slug) }}";
            return;
        }

        const minutes = Math.floor(remainingSeconds / 60);
        const seconds = remainingSeconds % 60;

        timerElement.innerText = `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;

        if (remainingSeconds <= 120) {
            timerElement.className = "text-2xl font-black font-mono tracking-wider text-rose-400 animate-pulse";
        } else if (remainingSeconds <= 300) {
            timerElement.className = "text-2xl font-black font-mono tracking-wider text-amber-400";
        }

        remainingSeconds--;
    }

    updateCountdown();
    setInterval(updateCountdown, 1000);
</script>
@endpush
@endsection