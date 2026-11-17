@extends('layouts.app')

@section('title', 'Paiement Sécurisé — ' . $reservation->reference)

@push('styles')
<style>
    .credit-card-preview {
        background: linear-gradient(135deg, #1e1b4b 0%, #312e81 50%, #4338ca 100%);
        box-shadow: 0 15px 35px -5px rgba(67, 56, 202, 0.4);
    }
</style>
@endpush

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
                <!-- Step 2 -->
                <div class="flex flex-col items-center gap-1.5 text-emerald-400">
                    <div class="w-8 h-8 rounded-full bg-emerald-500/20 border border-emerald-500/40 flex items-center justify-center font-bold text-xs">
                        <i class="fa-solid fa-check text-[10px]"></i>
                    </div>
                    <span class="font-semibold hidden sm:inline">2. Récapitulatif</span>
                    <span class="font-semibold sm:hidden text-[10px]">Détails</span>
                </div>
                <!-- Step 3 (Active) -->
                <div class="flex flex-col items-center gap-1.5 text-indigo-400">
                    <div class="w-8 h-8 rounded-full bg-indigo-600 text-white shadow-lg shadow-indigo-600/40 flex items-center justify-center font-bold text-xs ring-4 ring-indigo-500/20">
                        3
                    </div>
                    <span class="font-extrabold hidden sm:inline">3. Paiement Sécurisé</span>
                    <span class="font-extrabold sm:hidden text-[10px]">Paiement</span>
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

        <!-- Top Header & Live Timer -->
        <div class="bg-gradient-to-r from-indigo-950/80 via-slate-900 to-indigo-950/80 border border-indigo-500/30 rounded-3xl p-6 sm:p-7 shadow-2xl backdrop-blur-md flex flex-col sm:flex-row sm:items-center sm:justify-between gap-6">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 rounded-2xl bg-indigo-600/20 text-indigo-400 border border-indigo-500/30 flex items-center justify-center text-2xl shadow-inner flex-shrink-0">
                    <i class="fa-solid fa-credit-card"></i>
                </div>
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-emerald-400 flex items-center gap-1.5">
                        <i class="fa-solid fa-shield-halved"></i> Paiement 100% Sécurisé & Idempotent
                    </span>
                    <h1 class="text-xl sm:text-2xl font-bold text-white font-display mt-0.5">Règlement de la Commande #{{ $reservation->reference }}</h1>
                    <p class="text-xs text-slate-400 mt-0.5">Vos places sont temporairement réservées. Veuillez valider votre règlement avant l'expiration du temps restant.</p>
                </div>
            </div>

            <!-- Countdown Timer -->
            <div class="flex items-center gap-3 bg-slate-950/90 border border-slate-800 px-5 py-3 rounded-2xl self-start sm:self-auto shadow-inner">
                <i class="fa-regular fa-clock text-indigo-400 text-lg"></i>
                <div>
                    <span class="text-[10px] text-slate-400 uppercase tracking-wider block">Temps restant</span>
                    <span id="countdown-timer" class="text-2xl font-black font-mono tracking-wider text-white">10:00</span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <!-- Left 7 Cols: Payment Form & Gateway Simulator -->
            <div class="lg:col-span-7 space-y-6">

                <!-- Interactive Card Visualizer -->
                <div class="credit-card-preview p-6 rounded-3xl text-white space-y-6 border border-indigo-400/30 relative overflow-hidden">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="w-10 h-7 rounded-md bg-amber-400/90 border border-amber-300 shadow-inner flex items-center justify-center">
                                <span class="w-6 h-4 border border-amber-600/40 rounded-sm"></span>
                            </span>
                            <i class="fa-solid fa-wifi text-indigo-200 text-xs rotate-90"></i>
                        </div>
                        <span class="text-xs font-bold tracking-widest uppercase text-indigo-200">EventFlow Pay</span>
                    </div>

                    <div class="space-y-1">
                        <span class="text-[9px] uppercase tracking-widest text-indigo-200/80 font-mono">Numéro de carte</span>
                        <p id="preview-card-number" class="text-lg sm:text-xl font-mono tracking-widest font-bold">4532 •••• •••• 4242</p>
                    </div>

                    <div class="flex justify-between items-end text-xs">
                        <div>
                            <span class="text-[9px] uppercase tracking-widest text-indigo-200/80 block">Titulaire</span>
                            <span id="preview-card-holder" class="font-bold uppercase tracking-wider">{{ Auth::user()->name }}</span>
                        </div>
                        <div>
                            <span class="text-[9px] uppercase tracking-widest text-indigo-200/80 block text-right">Expire</span>
                            <span id="preview-card-expiry" class="font-mono font-bold">12/28</span>
                        </div>
                    </div>
                </div>

                <form id="payment-form" action="{{ route('reservations.process-payment', $reservation->reference) }}" method="POST" class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 sm:p-7 space-y-6 shadow-xl">
                    @csrf
                    <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
                    <input type="hidden" name="payment_method" value="simulation">

                    <div class="flex items-center justify-between border-b border-slate-800 pb-4">
                        <h3 class="text-base font-bold text-white flex items-center gap-2">
                            <i class="fa-solid fa-lock text-indigo-400 text-sm"></i>
                            <span>Coordonnées Bancaires</span>
                        </h3>
                        <div class="flex items-center gap-2.5 text-slate-400 text-lg">
                            <i class="fa-brands fa-cc-visa text-blue-400" title="Visa"></i>
                            <i class="fa-brands fa-cc-mastercard text-amber-400" title="Mastercard"></i>
                            <i class="fa-brands fa-cc-amex text-cyan-400" title="American Express"></i>
                        </div>
                    </div>

                    <!-- Sandbox Simulator Switcher -->
                    <div class="bg-indigo-950/40 border border-indigo-500/25 rounded-2xl p-4 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-indigo-300 uppercase tracking-wider flex items-center gap-1.5">
                                <i class="fa-solid fa-flask text-indigo-400"></i> Simulateur Passerelle de Paiement
                            </span>
                            <span class="text-[10px] px-2.5 py-0.5 rounded-full bg-indigo-500/20 text-indigo-300 border border-indigo-500/30 font-semibold">Mode Test Actif</span>
                        </div>
                        <p class="text-xs text-slate-400">
                            Sélectionnez le scénario à simuler pour tester la réaction du système et la génération des billets :
                        </p>

                        <div class="grid grid-cols-2 gap-3 pt-1">
                            <label class="flex items-center gap-2.5 p-3 rounded-xl border border-emerald-500/30 bg-emerald-950/20 hover:bg-emerald-950/40 cursor-pointer transition">
                                <input type="radio" name="simulation_action" value="success" checked class="text-emerald-500 focus:ring-emerald-400">
                                <div>
                                    <p class="text-xs font-bold text-emerald-300">Paiement Réussi</p>
                                    <p class="text-[10px] text-slate-400">Autorisation accordée</p>
                                </div>
                            </label>
                            <label class="flex items-center gap-2.5 p-3 rounded-xl border border-rose-500/30 bg-rose-950/20 hover:bg-rose-950/40 cursor-pointer transition">
                                <input type="radio" name="simulation_action" value="fail" class="text-rose-500 focus:ring-rose-400">
                                <div>
                                    <p class="text-xs font-bold text-rose-300">Refus Bancaire</p>
                                    <p class="text-[10px] text-slate-400">Code 51 (Fonds insuffisants)</p>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Card Form Inputs -->
                    <div class="space-y-4">
                        <div>
                            <label for="card_holder" class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Nom sur la carte</label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-500 text-xs">
                                    <i class="fa-regular fa-user"></i>
                                </span>
                                <input type="text" id="card_holder" name="card_holder" value="{{ Auth::user()->name }}" required
                                       oninput="document.getElementById('preview-card-holder').innerText = this.value || 'NOM TITULAIRE'"
                                       class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-white placeholder-slate-500 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 outline-none transition">
                            </div>
                        </div>

                        <div>
                            <label for="card_number" class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Numéro de carte</label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-500 text-xs">
                                    <i class="fa-regular fa-credit-card"></i>
                                </span>
                                <input type="text" id="card_number" name="card_number" value="4532 •••• •••• 4242" placeholder="4532 0000 0000 4242" required
                                       oninput="document.getElementById('preview-card-number').innerText = this.value || '•••• •••• •••• ••••'"
                                       class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-white placeholder-slate-500 text-sm font-mono focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 outline-none transition">
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label for="expiry" class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Expiration (MM/AA)</label>
                                <input type="text" id="expiry" name="expiry" value="12/28" placeholder="MM/AA" required
                                       oninput="document.getElementById('preview-card-expiry').innerText = this.value || 'MM/AA'"
                                       class="w-full px-4 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-white placeholder-slate-500 text-sm font-mono focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 outline-none transition">
                            </div>
                            <div>
                                <label for="cvv" class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Cryptogramme (CVV)</label>
                                <div class="relative">
                                    <input type="password" id="cvv" name="cvv" value="888" maxlength="4" placeholder="123" required
                                           class="w-full px-4 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-white placeholder-slate-500 text-sm font-mono focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 outline-none transition">
                                    <span class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-500 text-xs" title="Les 3 chiffres au verso">
                                        <i class="fa-solid fa-circle-question"></i>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Security and Idempotency Indicator -->
                    <div class="p-3.5 rounded-xl bg-slate-950/80 border border-slate-800 text-[11px] text-slate-400 flex items-center gap-3">
                        <i class="fa-solid fa-fingerprint text-indigo-400 text-lg flex-shrink-0"></i>
                        <div class="flex-grow">
                            <span class="font-bold text-slate-300">Clé d'idempotence :</span>
                            <span class="font-mono text-indigo-400">{{ substr($idempotencyKey, 0, 16) }}...</span>
                            <p class="text-[10px] text-slate-500 mt-0.5">Empêche formellement tout double prélèvement en cas de soumission simultanée.</p>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" id="submit-btn" class="w-full py-4 px-6 rounded-2xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-base shadow-xl shadow-indigo-600/30 hover:shadow-indigo-600/50 transition flex items-center justify-center gap-3 cursor-pointer glow-hover">
                        <i class="fa-solid fa-lock text-sm"></i>
                        <span>Payer {{ number_format($reservation->total_amount, 2) }} MAD</span>
                    </button>

                    <p class="text-[11px] text-center text-slate-500 flex items-center justify-center gap-2">
                        <i class="fa-solid fa-shield-halved text-emerald-400"></i>
                        <span>Chiffrement TLS 256-bit — Coordonnées bancaires traitées avec intégrité absolue.</span>
                    </p>
                </form>
            </div>

            <!-- Right 5 Cols: Order Summary & Event Details -->
            <div class="lg:col-span-5 space-y-6">
                <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 sm:p-7 space-y-6 shadow-xl">
                    <h3 class="text-base font-bold text-white border-b border-slate-800 pb-3 flex items-center gap-2">
                        <i class="fa-solid fa-receipt text-indigo-400"></i>
                        <span>Récapitulatif de Commande</span>
                    </h3>

                    <!-- Event Mini Card -->
                    <div class="flex gap-4 items-center p-3 rounded-2xl bg-slate-950 border border-slate-800">
                        <img src="{{ $event->image_url }}" alt="{{ $event->title }}" class="w-16 h-16 rounded-xl object-cover border border-slate-800 flex-shrink-0">
                        <div class="space-y-0.5 overflow-hidden">
                            <h4 class="font-bold text-white text-sm truncate">{{ $event->title }}</h4>
                            <p class="text-xs text-indigo-400">{{ $event->category->name }}</p>
                            <p class="text-[11px] text-slate-400 truncate">{{ $event->venue->name }} — {{ $event->venue->city }}</p>
                        </div>
                    </div>

                    <!-- Seats List -->
                    <div class="space-y-2">
                        <p class="text-xs font-semibold text-slate-400">Places sélectionnées ({{ $items->count() }}) :</p>
                        @foreach ($items as $item)
                            <div class="flex items-center justify-between py-1.5 px-3 rounded-xl bg-slate-950/60 border border-slate-800/80 text-xs">
                                <span class="text-slate-300 font-medium">Rang {{ $item->seat->row_label }}, N°{{ $item->seat->seat_number }} ({{ $item->seat->section->name }})</span>
                                <span class="font-bold text-white">{{ number_format($item->unit_price, 2) }} MAD</span>
                            </div>
                        @endforeach
                    </div>

                    <!-- Total Amount Display -->
                    <div class="pt-4 border-t border-slate-800 space-y-2 text-xs">
                        <div class="flex justify-between text-slate-400">
                            <span>Total HT</span>
                            <span class="font-semibold text-slate-300">{{ number_format($reservation->total_amount, 2) }} MAD</span>
                        </div>
                        <div class="flex justify-between text-slate-400">
                            <span>Frais de billetterie</span>
                            <span class="font-semibold text-emerald-400">0.00 MAD</span>
                        </div>
                        <div class="pt-2 border-t border-slate-800 flex justify-between items-baseline">
                            <span class="text-sm font-bold text-white">Net à payer</span>
                            <span class="text-2xl font-black text-indigo-400 font-display">
                                {{ number_format($reservation->total_amount, 2) }} <span class="text-xs text-slate-400 font-normal">MAD</span>
                            </span>
                        </div>
                    </div>

                    <!-- Cancel link -->
                    <form action="{{ route('reservations.cancel', $reservation->reference) }}" method="POST" onsubmit="return confirm('Voulez-vous abandonner ce paiement et libérer vos places ?');">
                        @csrf
                        <button type="submit" class="w-full py-2.5 text-center text-xs text-slate-500 hover:text-rose-400 transition cursor-pointer">
                            <i class="fa-solid fa-arrow-left me-1"></i> Annuler et retourner au plan des places
                        </button>
                    </form>
                </div>
            </div>
        </div>

    </div>
</div>

@push('scripts')
<script>
    let remainingSeconds = {{ $remainingSeconds }};
    const timerElement = document.getElementById('countdown-timer');
    const paymentForm = document.getElementById('payment-form');
    const submitBtn = document.getElementById('submit-btn');

    function updateCountdown() {
        if (remainingSeconds <= 0) {
            timerElement.innerText = "00:00";
            timerElement.className = "text-2xl font-black font-mono tracking-wider text-rose-500";
            alert("Votre délai de paiement de 10 minutes a expiré. Vos places ont été libérées.");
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

    // Prevent double submission from client side
    paymentForm.addEventListener('submit', function() {
        submitBtn.disabled = true;
        submitBtn.classList.add('opacity-75', 'cursor-not-allowed');
        submitBtn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin text-sm"></i> Traitement sécurisé en cours...';
    });
</script>
@endpush
@endsection