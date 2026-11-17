@extends('layouts.app')

@section('title', 'Scanner de Contrôle d\'Accès — Organisateur')

@section('content')
<div class="py-8 bg-slate-950 min-h-screen">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

        <!-- Top Header & Event Selector -->
        <div class="bg-gradient-to-r from-slate-900 via-slate-900 to-indigo-950/60 border border-slate-800 rounded-3xl p-6 shadow-xl flex flex-col md:flex-row md:items-center md:justify-between gap-6">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 rounded-2xl bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 flex items-center justify-center text-2xl shadow-inner">
                    <i class="fa-solid fa-qrcode"></i>
                </div>
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-emerald-400 flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                        Poste de Contrôle d'Accès en Direct
                    </span>
                    <h1 class="text-xl font-bold text-white font-display mt-0.5">Validation des Billets à l'Entrée</h1>
                    <p class="text-xs text-slate-400">Vérification cryptographique instantanée des signatures HMAC-SHA256.</p>
                </div>
            </div>

            <!-- Event Selector Filter -->
            <form action="{{ route('organizer.scanner') }}" method="GET" class="flex items-center gap-2">
                <label for="event_id" class="text-xs text-slate-400 font-medium whitespace-nowrap">Événement :</label>
                <select name="event_id" id="event_id" onchange="this.form.submit()"
                        class="bg-slate-950 border border-slate-700 text-white text-xs rounded-xl px-3 py-2 outline-none focus:border-indigo-500 transition max-w-xs">
                    @forelse ($events as $evt)
                        <option value="{{ $evt->id }}" {{ $selectedEvent && $selectedEvent->id === $evt->id ? 'selected' : '' }}>
                            {{ $evt->title }} ({{ $evt->start_time->format('d/m H:i') }})
                        </option>
                    @empty
                        <option value="">Aucun événement disponible</option>
                    @endforelse
                </select>
            </form>
        </div>

        @if ($selectedEvent)
            <!-- Live Event Metrics Banner -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 space-y-1">
                    <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider block">Billets Émis</span>
                    <span class="text-2xl font-black text-white font-display">{{ $stats['total_issued'] }}</span>
                    <span class="text-[10px] text-slate-500 block">Total réservations payées</span>
                </div>

                <div class="bg-slate-900 border border-emerald-500/20 rounded-2xl p-4 space-y-1">
                    <span class="text-[11px] font-semibold text-emerald-400 uppercase tracking-wider block">Entrées Validées</span>
                    <span class="text-2xl font-black text-emerald-400 font-display" id="metric-checked-in">{{ $stats['checked_in'] }}</span>
                    <span class="text-[10px] text-emerald-500/70 block">Personnes dans la salle</span>
                </div>

                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 space-y-1">
                    <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider block">Places Restantes</span>
                    <span class="text-2xl font-black text-amber-400 font-display" id="metric-remaining">{{ $stats['remaining'] }}</span>
                    <span class="text-[10px] text-slate-500 block">En attente d'arrivée</span>
                </div>

                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 space-y-1">
                    <span class="text-[11px] font-semibold text-indigo-400 uppercase tracking-wider block">Taux d'Affluence</span>
                    <span class="text-2xl font-black text-indigo-400 font-display" id="metric-rate">{{ $stats['attendance_rate'] }}%</span>
                    <div class="w-full bg-slate-950 rounded-full h-1.5 mt-2 overflow-hidden">
                        <div id="metric-progress" class="bg-indigo-500 h-1.5 rounded-full transition-all duration-500" style="width: {{ $stats['attendance_rate'] }}%"></div>
                    </div>
                </div>
            </div>

            <!-- Scanner Workstation -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

                <!-- Left 7 Cols: Scan Input Station & Instant Result -->
                <div class="lg:col-span-7 space-y-6">

                    <!-- Scan Input Card -->
                    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 space-y-5 shadow-xl">
                        <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                            <h2 class="text-base font-bold text-white flex items-center gap-2">
                                <i class="fa-solid fa-barcode text-indigo-400"></i>
                                <span>Lecture du Billet</span>
                            </h2>
                            <span class="text-[10px] px-2.5 py-1 rounded-full bg-slate-800 text-slate-300 font-mono">
                                Douchette USB / Clavier / Caméra
                            </span>
                        </div>

                        <!-- Manual or Barcode Scanner Input Form -->
                        <form id="scanner-form" class="space-y-4" onsubmit="event.preventDefault(); submitScan();">
                            <div>
                                <label for="scan-input" class="block text-xs font-semibold text-slate-300 mb-1.5">
                                    Scanner ou coller le code QR (UUID ou Payload JSON) :
                                </label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-500 text-sm">
                                        <i class="fa-solid fa-qrcode text-indigo-400"></i>
                                    </span>
                                    <input type="text" id="scan-input" autofocus placeholder="Pointez la douchette ou collez le code du billet..."
                                           class="w-full pl-10 pr-24 py-3 rounded-2xl bg-slate-950 border border-slate-700 text-white placeholder-slate-500 text-sm font-mono focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 outline-none transition shadow-inner">
                                    <button type="submit" id="scan-submit-btn" class="absolute inset-y-1.5 right-1.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold transition flex items-center gap-1.5">
                                        <i class="fa-solid fa-check"></i>
                                        <span>Valider</span>
                                    </button>
                                </div>
                                <p class="text-[10px] text-slate-500 mt-1">Appuyez sur Entrée ou laissez la douchette soumettre automatiquement.</p>
                            </div>
                        </form>

                        <!-- Fast Test Buttons (Quick Simulation Scenarios) -->
                        <div class="pt-2 border-t border-slate-800 space-y-2">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Tests de Scénarios Rapides :</span>
                            <div class="flex flex-wrap gap-2 text-xs">
                                <button type="button" onclick="testValidTicket()" class="px-3 py-1.5 rounded-xl bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 text-xs font-semibold transition flex items-center gap-1.5">
                                    <i class="fa-solid fa-circle-check"></i> Test Billet Valide
                                </button>
                                <button type="button" onclick="testTamperedSignature()" class="px-3 py-1.5 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/30 text-xs font-semibold transition flex items-center gap-1.5">
                                    <i class="fa-solid fa-skull-crossbones"></i> Test Faux Billet (Falsifié)
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Instant Scan Result Feedback Card -->
                    <div id="result-box" class="hidden rounded-3xl p-6 border shadow-2xl transition-all duration-300">
                        <!-- Populated by JavaScript -->
                    </div>

                </div>

                <!-- Right 5 Cols: Live Activity Log -->
                <div class="lg:col-span-5 space-y-4">
                    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 space-y-4 shadow-xl">
                        <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                            <h3 class="text-sm font-bold text-white flex items-center gap-2">
                                <i class="fa-solid fa-clock-rotate-left text-indigo-400"></i>
                                <span>Dernières Entrées Validées</span>
                            </h3>
                            <span class="text-[10px] text-slate-500" id="log-count">{{ $recentCheckIns->count() }} entrées</span>
                        </div>

                        <div id="checkins-list" class="space-y-2.5 max-h-[480px] overflow-y-auto pr-1">
                            @forelse ($recentCheckIns as $item)
                                <div class="p-3 rounded-2xl bg-slate-950 border border-slate-800 text-xs flex items-center justify-between">
                                    <div class="space-y-0.5">
                                        <p class="font-bold text-white">{{ $item->reservation->user->name ?? 'Spectateur' }}</p>
                                        <p class="text-[11px] text-indigo-400">
                                            Rang {{ $item->seat->row_label }}, Place {{ $item->seat->seat_number }} ({{ $item->seat->section->name }})
                                        </p>
                                        <p class="text-[10px] font-mono text-slate-500">{{ $item->ticket_number }}</p>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-[10px] px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-400 font-bold block mb-1">
                                            Entrée
                                        </span>
                                        <span class="text-[10px] text-slate-400">
                                            {{ $item->checked_in_at ? $item->checked_in_at->format('H:i:s') : 'Validé' }}
                                        </span>
                                    </div>
                                </div>
                            @empty
                                <div id="no-checkins-msg" class="text-center py-8 text-xs text-slate-500">
                                    <i class="fa-solid fa-user-slash text-2xl mb-2 text-slate-600 block"></i>
                                    Aucune entrée enregistrée pour le moment.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

            </div>
        @else
            <div class="bg-slate-900 border border-slate-800 rounded-3xl p-12 text-center text-slate-400">
                <i class="fa-solid fa-calendar-xmark text-3xl mb-3 text-slate-600"></i>
                <p>Aucun événement disponible sous votre compte organisateur.</p>
            </div>
        @endif

    </div>
</div>

@push('scripts')
<script>
    const currentEventId = {{ $selectedEvent ? $selectedEvent->id : 'null' }};
    const scanInput = document.getElementById('scan-input');
    const resultBox = document.getElementById('result-box');
    const checkinsList = document.getElementById('checkins-list');

    // Audio Feedback using Web Audio API
    function playAudioTone(isSuccess) {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();

            osc.connect(gain);
            gain.connect(ctx.destination);

            if (isSuccess) {
                // Happy high double beep
                osc.type = 'sine';
                osc.frequency.setValueAtTime(800, ctx.currentTime);
                osc.frequency.setValueAtTime(1200, ctx.currentTime + 0.1);
                gain.gain.setValueAtTime(0.3, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.25);
                osc.start(ctx.currentTime);
                osc.stop(ctx.currentTime + 0.25);
            } else {
                // Low buzz error tone
                osc.type = 'sawtooth';
                osc.frequency.setValueAtTime(220, ctx.currentTime);
                osc.frequency.setValueAtTime(160, ctx.currentTime + 0.15);
                gain.gain.setValueAtTime(0.4, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.4);
                osc.start(ctx.currentTime);
                osc.stop(ctx.currentTime + 0.4);
            }
        } catch(e) {
            // Audio context not allowed without prior interaction or disabled
        }
    }

    async function submitScan(customPayload = null) {
        const payload = customPayload || scanInput.value.trim();
        if (!payload) return;

        scanInput.value = '';
        scanInput.disabled = true;

        try {
            const response = await fetch("{{ route('organizer.scanner.verify') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': window.csrfToken
                },
                body: JSON.stringify({
                    payload: payload,
                    event_id: currentEventId
                })
            });

            const data = await response.json();
            displayResult(data);

            if (data.success) {
                playAudioTone(true);
                prependCheckIn(data.ticket);
                incrementMetrics();
            } else {
                playAudioTone(false);
            }

        } catch (error) {
            displayResult({
                success: false,
                code: 'NETWORK_ERROR',
                message: 'Erreur réseau ou perte de connexion lors de la vérification.'
            });
            playAudioTone(false);
        } finally {
            scanInput.disabled = false;
            scanInput.focus();
        }
    }

    function displayResult(res) {
        resultBox.classList.remove('hidden');

        if (res.success) {
            resultBox.className = "rounded-3xl p-6 border shadow-2xl transition-all duration-300 bg-emerald-950/40 border-emerald-500/40";
            resultBox.innerHTML = `
                <div class="flex items-start gap-4">
                    <div class="w-14 h-14 rounded-2xl bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 flex items-center justify-center text-3xl shadow-inner flex-shrink-0">
                        <i class="fa-solid fa-check"></i>
                    </div>
                    <div class="space-y-1 flex-grow">
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-emerald-500 text-white">
                                ACCÈS AUTORISÉ
                            </span>
                            <span class="text-xs text-slate-400 font-mono">${res.ticket ? res.ticket.ticket_number : ''}</span>
                        </div>
                        <h3 class="text-lg font-bold text-white">${res.ticket ? res.ticket.attendee_name : 'Spectateur'}</h3>
                        <p class="text-xs text-emerald-300 font-semibold">${res.ticket ? res.ticket.seat_label : ''} (${res.ticket ? res.ticket.section_name : ''})</p>
                        <p class="text-[11px] text-slate-400">${res.message}</p>
                    </div>
                </div>
            `;
        } else {
            resultBox.className = "rounded-3xl p-6 border shadow-2xl transition-all duration-300 bg-rose-950/40 border-rose-500/40";
            resultBox.innerHTML = `
                <div class="flex items-start gap-4">
                    <div class="w-14 h-14 rounded-2xl bg-rose-500/20 text-rose-400 border border-rose-500/30 flex items-center justify-center text-3xl shadow-inner flex-shrink-0 animate-pulse">
                        <i class="fa-solid fa-xmark"></i>
                    </div>
                    <div class="space-y-1 flex-grow">
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-rose-500 text-white">
                                ACCÈS REFUSÉ (${res.code})
                            </span>
                            ${res.ticket ? `<span class="text-xs text-slate-400 font-mono">${res.ticket.ticket_number}</span>` : ''}
                        </div>
                        <h3 class="text-base font-bold text-white">${res.message}</h3>
                        ${res.ticket ? `
                            <p class="text-xs text-slate-300">Titulaire : <strong>${res.ticket.attendee_name}</strong> — ${res.ticket.seat_label}</p>
                            ${res.ticket.checked_in_at ? `<p class="text-[11px] text-amber-300 font-mono">Dernier passage enregistré : ${res.ticket.checked_in_at}</p>` : ''}
                        ` : ''}
                    </div>
                </div>
            `;
        }
    }

    function prependCheckIn(ticket) {
        if (!ticket) return;

        const emptyMsg = document.getElementById('no-checkins-msg');
        if (emptyMsg) emptyMsg.remove();

        const row = document.createElement('div');
        row.className = "p-3 rounded-2xl bg-slate-950 border border-emerald-500/30 text-xs flex items-center justify-between animate-slide-in";
        row.innerHTML = `
            <div class="space-y-0.5">
                <p class="font-bold text-white">${ticket.attendee_name}</p>
                <p class="text-[11px] text-indigo-400">${ticket.seat_label} (${ticket.section_name})</p>
                <p class="text-[10px] font-mono text-slate-500">${ticket.ticket_number}</p>
            </div>
            <div class="text-right">
                <span class="text-[10px] px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-400 font-bold block mb-1">
                    À l'instant
                </span>
                <span class="text-[10px] text-slate-400">${ticket.checked_in_at || 'Maintenant'}</span>
            </div>
        `;

        checkinsList.prepend(row);
    }

    function incrementMetrics() {
        const checkedInEl = document.getElementById('metric-checked-in');
        const remainingEl = document.getElementById('metric-remaining');
        const rateEl = document.getElementById('metric-rate');
        const progressEl = document.getElementById('metric-progress');

        let checkedIn = parseInt(checkedInEl.innerText) || 0;
        let remaining = parseInt(remainingEl.innerText) || 0;

        checkedIn++;
        remaining = Math.max(0, remaining - 1);

        checkedInEl.innerText = checkedIn;
        remainingEl.innerText = remaining;

        const total = checkedIn + remaining;
        const rate = total > 0 ? ((checkedIn / total) * 100).toFixed(1) : 0;

        rateEl.innerText = `${rate}%`;
        if (progressEl) progressEl.style.width = `${rate}%`;
    }

    // Quick Simulation Test Helpers
    async function testValidTicket() {
        // Fetch or simulate latest ticket
        scanInput.value = "SIMULATION_VALID_TICKET";
        submitScan("SIMULATION_VALID_TICKET");
    }

    function testTamperedSignature() {
        const tamperedJson = JSON.stringify({
            uuid: "00000000-0000-0000-0000-000000000000",
            ticket_no: "TKT-FAKE-9999",
            seat_id: 1,
            event_id: currentEventId,
            sig: "falsified_counterfeit_signature_hash_123456789"
        });
        submitScan(tamperedJson);
    }
</script>
@endpush
@endsection
