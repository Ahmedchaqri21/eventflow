@extends('layouts.app')

@section('title', 'Choix des places sur plan — ' . $event->title)

@push('styles')
<style>
    .seat-btn {
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    }
    .seat-btn:hover:not(:disabled) {
        transform: scale(1.22);
        z-index: 25;
        box-shadow: 0 0 12px rgba(129, 140, 248, 0.6);
    }
    .seat-btn.selected {
        transform: scale(1.18);
        box-shadow: 0 0 16px rgba(99, 102, 241, 0.9);
        animation: seatPulse 2s infinite;
    }
    @keyframes seatPulse {
        0%, 100% { box-shadow: 0 0 14px rgba(99, 102, 241, 0.8); }
        50% { box-shadow: 0 0 22px rgba(99, 102, 241, 1); }
    }
    #plan-zoom-wrapper {
        transition: transform 0.25s ease-out;
        transform-origin: center top;
    }
</style>
@endpush

@section('content')
<div class="py-8 bg-slate-950 min-h-screen text-slate-100 flex flex-col justify-between">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full space-y-6">

        <!-- Top Header & Back Link -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 border-b border-slate-800 pb-5">
            <div>
                <a href="{{ route('events.show', $event->slug) }}" class="text-xs text-indigo-400 hover:text-indigo-300 transition inline-flex items-center gap-1.5 mb-1.5">
                    <i class="fa-solid fa-arrow-left text-[10px]"></i>
                    <span>Retour à la fiche de l'événement</span>
                </a>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-white font-display tracking-tight">{{ $event->title }}</h1>
                <p class="text-xs text-slate-400 mt-1 flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5">
                        <i class="fa-regular fa-calendar text-indigo-400"></i>
                        <span>{{ $event->start_time->format('d/m/Y à H:i') }}</span>
                    </span>
                    <span>•</span>
                    <span class="inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-location-dot text-rose-500"></i>
                        <span>{{ $event->venue->name }} ({{ $event->venue->city }})</span>
                    </span>
                    <span>•</span>
                    <span class="text-slate-500 font-mono">Max. 6 places par commande</span>
                </p>
            </div>

            <!-- Live Status & Zoom Controls Indicator -->
            <div class="flex items-center gap-2.5">
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                    <span>Direct</span>
                </span>

                <!-- Zoom Controls -->
                <div class="flex items-center bg-slate-900 border border-slate-800 rounded-xl p-1 gap-1">
                    <button type="button" onclick="zoomIn()" class="w-8 h-8 rounded-lg bg-slate-950 hover:bg-slate-800 text-slate-300 hover:text-white transition flex items-center justify-center text-xs" title="Zoom avant">
                        <i class="fa-solid fa-magnifying-glass-plus"></i>
                    </button>
                    <button type="button" onclick="zoomOut()" class="w-8 h-8 rounded-lg bg-slate-950 hover:bg-slate-800 text-slate-300 hover:text-white transition flex items-center justify-center text-xs" title="Zoom arrière">
                        <i class="fa-solid fa-magnifying-glass-minus"></i>
                    </button>
                    <button type="button" onclick="resetZoom()" class="w-8 h-8 rounded-lg bg-slate-950 hover:bg-slate-800 text-slate-300 hover:text-white transition flex items-center justify-center text-xs" title="Réinitialiser zoom">
                        <i class="fa-solid fa-arrows-rotate"></i>
                    </button>
                </div>

                <!-- Refresh Button -->
                <button type="button" onclick="fetchSeatsStatus()" class="p-2.5 rounded-xl bg-slate-900 border border-slate-800 text-slate-400 hover:text-white transition" title="Actualiser le plan">
                    <i id="refresh-icon" class="fa-solid fa-rotate text-xs"></i>
                </button>
            </div>
        </div>

        <!-- Legend Bar -->
        <div class="flex flex-wrap items-center justify-center gap-5 sm:gap-8 p-3.5 sm:p-4 rounded-2xl bg-slate-900/90 border border-slate-800/80 text-xs backdrop-blur-md shadow-lg">
            <div class="flex items-center gap-2">
                <span class="w-4 h-4 rounded-md bg-emerald-500/20 border border-emerald-500/50 flex items-center justify-center text-[10px] text-emerald-300"></span>
                <span class="text-slate-300 font-medium">Disponible</span>
            </div>
            <div class="flex items-center gap-2">
                <span class="w-4 h-4 rounded-md bg-indigo-600 border border-indigo-400 shadow-md shadow-indigo-600/50"></span>
                <span class="text-slate-300 font-medium">Sélectionné (<span id="legend-selected-count">0</span>/6)</span>
            </div>
            <div class="flex items-center gap-2">
                <span class="w-4 h-4 rounded-md bg-amber-500/20 border border-amber-500/50 flex items-center justify-center text-[10px] text-amber-300">
                    <i class="fa-solid fa-lock text-[8px]"></i>
                </span>
                <span class="text-slate-300 font-medium">En cours de réservation (Bloqué)</span>
            </div>
            <div class="flex items-center gap-2">
                <span class="w-4 h-4 rounded-md bg-slate-800 border border-slate-700 opacity-60 flex items-center justify-center text-slate-500">
                    <i class="fa-solid fa-xmark text-[8px]"></i>
                </span>
                <span class="text-slate-400 font-medium">Vendu / Indisponible</span>
            </div>
        </div>

        <!-- Error / Warning Banner -->
        <div id="selection-error" class="hidden p-4 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs flex items-center justify-between animate-slide-in shadow-xl">
            <div class="flex items-center gap-3">
                <i class="fa-solid fa-circle-exclamation text-lg text-rose-400"></i>
                <span id="selection-error-text" class="font-medium">Message d'erreur</span>
            </div>
            <button type="button" onclick="this.parentElement.classList.add('hidden')" class="p-1 text-rose-400 hover:text-white transition">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <!-- Seating Stage Graphic Banner -->
        <div class="text-center space-y-2">
            <div class="max-w-xl mx-auto py-3 px-6 rounded-t-3xl bg-gradient-to-b from-indigo-500/30 via-indigo-600/10 to-transparent border-t-2 border-indigo-400/80 shadow-lg shadow-indigo-500/10">
                <span class="text-xs uppercase font-extrabold tracking-widest text-indigo-300 flex items-center justify-center gap-3">
                    <i class="fa-solid fa-angles-down text-indigo-400 animate-bounce"></i>
                    <span>SCÈNE / TERRAIN DE JEU</span>
                    <i class="fa-solid fa-angles-down text-indigo-400 animate-bounce"></i>
                </span>
            </div>
        </div>

        <!-- Interactive Plan Container -->
        <div class="bg-slate-900/60 border border-slate-800 rounded-3xl p-4 sm:p-10 shadow-2xl overflow-x-auto min-h-[480px] flex items-center justify-center relative">
            <div id="plan-loading" class="absolute inset-0 bg-slate-950/80 backdrop-blur-sm z-30 flex items-center justify-center">
                <div class="text-center space-y-3">
                    <i class="fa-solid fa-circle-notch fa-spin text-3xl text-indigo-500"></i>
                    <p class="text-xs font-semibold text-slate-300">Synchronisation des places avec la base de données...</p>
                </div>
            </div>

            <!-- Dynamic Zones Rendered by JS inside Zoom Wrapper -->
            <div id="plan-zoom-wrapper" class="w-full max-w-4xl py-4">
                <div id="sections-display" class="space-y-10 w-full"></div>
            </div>
        </div>
    </div>

    <!-- Floating Dock : Order Summary & Hold Action -->
    <div id="reservation-dock" class="sticky bottom-0 z-40 bg-slate-900/95 backdrop-blur-md border-t border-slate-800 py-4 px-4 sm:px-8 mt-10 shadow-2xl">
        <div class="max-w-7xl mx-auto flex flex-col md:flex-row items-center justify-between gap-4">
            <!-- Selected Seats Summary -->
            <div class="flex flex-col sm:flex-row items-center gap-4 w-full md:w-auto">
                <div class="text-center sm:text-left">
                    <div class="flex items-center gap-2 justify-center sm:justify-start">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Places sélectionnées :</span>
                        <span id="dock-seats-count" class="px-2.5 py-0.5 rounded-full text-xs font-black bg-indigo-600 text-white shadow-sm">0 / 6</span>
                    </div>
                    <div id="selected-chips" class="flex flex-wrap items-center justify-center sm:justify-start gap-2 mt-2 max-w-xl">
                        <span class="text-xs text-slate-500 italic">Cliquez sur un siège disponible pour le sélectionner</span>
                    </div>
                </div>
            </div>

            <!-- Price & Action Button -->
            <div class="flex items-center justify-between w-full md:w-auto gap-6 pt-3 md:pt-0 border-t md:border-t-0 border-slate-800">
                <div class="text-right">
                    <span class="text-[10px] text-slate-400 uppercase tracking-wider block">Total estimé</span>
                    <span id="dock-total-price" class="text-2xl font-black text-white font-display">0.00 <span class="text-xs font-normal text-slate-400">MAD</span></span>
                </div>

                @auth
                    <button id="btn-hold-seats" type="button" onclick="submitReservationHold()" disabled
                        class="px-8 py-3.5 rounded-xl font-bold text-sm bg-indigo-600 disabled:bg-slate-800 disabled:text-slate-500 disabled:cursor-not-allowed hover:bg-indigo-500 text-white shadow-xl shadow-indigo-600/30 transition flex items-center justify-center gap-2 cursor-pointer">
                        <span id="btn-hold-text">Bloquer mes places (10 min)</span>
                        <i id="btn-hold-icon" class="fa-solid fa-arrow-right text-xs"></i>
                    </button>
                @else
                    <a href="{{ route('login') }}?redirect={{ urlencode(request()->fullUrl()) }}" class="px-8 py-3.5 rounded-xl font-bold text-sm bg-indigo-600 hover:bg-indigo-500 text-white shadow-xl shadow-indigo-600/30 transition flex items-center gap-2">
                        <i class="fa-solid fa-lock text-xs"></i>
                        <span>Connectez-vous pour réserver</span>
                    </a>
                @endauth
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    const eventId = {{ $event->id }};
    const statusApiUrl = "{{ route('events.seats-status', $event->id) }}";
    const holdApiUrl = "{{ route('reservations.hold', $event->id) }}";

    let sectionsData = [];
    let selectedSeats = new Map(); // seatId -> { id, row, number, sectionName, price }
    let currentZoom = 1;

    // Zoom Helpers
    function zoomIn() {
        if (currentZoom < 1.6) {
            currentZoom += 0.15;
            applyZoom();
        }
    }
    function zoomOut() {
        if (currentZoom > 0.7) {
            currentZoom -= 0.15;
            applyZoom();
        }
    }
    function resetZoom() {
        currentZoom = 1;
        applyZoom();
    }
    function applyZoom() {
        const wrapper = document.getElementById('plan-zoom-wrapper');
        if (wrapper) {
            wrapper.style.transform = `scale(${currentZoom})`;
        }
    }

    // Fetch seating data upon load
    document.addEventListener('DOMContentLoaded', () => {
        fetchSeatsStatus();
        // Periodic background refresh every 15s to keep map updated
        setInterval(fetchSeatsStatus, 15000);
    });

    async function fetchSeatsStatus() {
        const refreshIcon = document.getElementById('refresh-icon');
        if (refreshIcon) refreshIcon.classList.add('fa-spin');

        try {
            const res = await fetch(statusApiUrl, {
                headers: { 'Accept': 'application/json' }
            });
            const data = await res.json();
            sectionsData = data.sections;
            renderSeatingPlan(sectionsData);
        } catch (err) {
            console.error('Erreur chargement places:', err);
        } finally {
            document.getElementById('plan-loading').classList.add('hidden');
            if (refreshIcon) refreshIcon.classList.remove('fa-spin');
        }
    }

    function renderSeatingPlan(sections) {
        const container = document.getElementById('sections-display');
        container.innerHTML = '';

        sections.forEach(sec => {
            const sectionDiv = document.createElement('div');
            sectionDiv.className = 'space-y-4';

            // Section Header
            const header = document.createElement('div');
            header.className = 'flex items-center justify-between pb-2 border-b border-slate-800';
            header.innerHTML = `
                <div class="flex items-center gap-3">
                    <span class="w-3.5 h-3.5 rounded-full shadow" style="background-color: ${sec.color}"></span>
                    <h3 class="font-bold text-white text-base">${sec.name}</h3>
                </div>
                <div class="text-xs text-indigo-400 font-extrabold font-display">
                    ${sec.price.toFixed(2)} MAD <span class="text-slate-500 font-normal">/ place</span>
                </div>
            `;
            sectionDiv.appendChild(header);

            // Group seats by row
            const rowsMap = new Map();
            sec.seats.forEach(s => {
                if (!rowsMap.has(s.row)) rowsMap.set(s.row, []);
                rowsMap.get(s.row).push(s);
            });

            // Rows Grid
            const grid = document.createElement('div');
            grid.className = 'space-y-2.5 flex flex-col items-center';

            rowsMap.forEach((seatsInRow, rowLabel) => {
                const rowDiv = document.createElement('div');
                rowDiv.className = 'flex items-center gap-2';

                // Left row label
                const rowIndicator = document.createElement('span');
                rowIndicator.className = 'w-7 text-center text-xs font-bold text-slate-500 font-mono select-none';
                rowIndicator.innerText = rowLabel;
                rowDiv.appendChild(rowIndicator);

                // Seat buttons
                seatsInRow.forEach(seat => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.dataset.seatId = seat.id;
                    btn.dataset.row = seat.row;
                    btn.dataset.number = seat.number;
                    btn.dataset.sectionName = sec.name;
                    btn.dataset.price = sec.price;

                    const isSelected = selectedSeats.has(seat.id);

                    // Style according to status
                    let classes = 'seat-btn w-7 h-7 sm:w-8 sm:h-8 rounded-lg flex items-center justify-center text-[10px] font-bold select-none cursor-pointer ';

                    if (isSelected) {
                        classes += 'bg-indigo-600 text-white border-2 border-indigo-400 selected';
                        btn.innerHTML = seat.number;
                        btn.onclick = () => toggleSeat(seat, sec.name, sec.price);
                    } else if (seat.status === 'booked' || seat.status === 'blocked') {
                        classes += 'bg-slate-800/80 text-slate-600 border border-slate-700/60 cursor-not-allowed opacity-40';
                        btn.disabled = true;
                        btn.innerHTML = '<i class="fa-solid fa-xmark text-[8px]"></i>';
                        btn.title = `Rang ${seat.row} - N°${seat.number} (Déjà réservé)`;
                    } else if (seat.status === 'locked') {
                        classes += 'bg-amber-500/20 text-amber-400 border border-amber-500/40 cursor-not-allowed';
                        btn.disabled = true;
                        btn.innerHTML = '<i class="fa-solid fa-lock text-[8px]"></i>';
                        btn.title = `Rang ${seat.row} - N°${seat.number} (En cours de réservation par un autre utilisateur)`;
                    } else {
                        // Available
                        classes += 'bg-emerald-500/15 hover:bg-emerald-500/30 text-emerald-300 border border-emerald-500/30';
                        btn.innerHTML = seat.number;
                        btn.title = `Rang ${seat.row} - N°${seat.number} (${sec.name} : ${sec.price.toFixed(2)} MAD)`;
                        btn.onclick = () => toggleSeat(seat, sec.name, sec.price);
                    }

                    btn.className = classes;
                    rowDiv.appendChild(btn);
                });

                // Right row label
                const rowIndicatorRight = rowIndicator.cloneNode(true);
                rowDiv.appendChild(rowIndicatorRight);

                grid.appendChild(rowDiv);
            });

            sectionDiv.appendChild(grid);
            container.appendChild(sectionDiv);
        });

        updateDock();
    }

    function toggleSeat(seat, sectionName, price) {
        hideError();

        if (selectedSeats.has(seat.id)) {
            selectedSeats.delete(seat.id);
        } else {
            if (selectedSeats.size >= 6) {
                showError("Vous ne pouvez pas sélectionner plus de 6 places par commande.");
                return;
            }
            selectedSeats.set(seat.id, {
                id: seat.id,
                row: seat.row,
                number: seat.number,
                sectionName: sectionName,
                price: price,
            });
        }

        renderSeatingPlan(sectionsData);
    }

    function updateDock() {
        const count = selectedSeats.size;
        document.getElementById('dock-seats-count').innerText = `${count} / 6`;
        document.getElementById('legend-selected-count').innerText = count;

        let total = 0;
        const chipsContainer = document.getElementById('selected-chips');
        chipsContainer.innerHTML = '';

        if (count === 0) {
            chipsContainer.innerHTML = '<span class="text-xs text-slate-500 italic">Cliquez sur un siège disponible pour le sélectionner</span>';
        } else {
            selectedSeats.forEach(s => {
                total += s.price;
                const chip = document.createElement('span');
                chip.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-indigo-500/20 text-indigo-300 border border-indigo-500/30';
                chip.innerHTML = `
                    <span>Rang ${s.row}-${s.number} (${s.price.toFixed(2)} MAD)</span>
                    <button type="button" onclick="removeSelectedSeat(${s.id})" class="text-indigo-300 hover:text-white ms-0.5" title="Retirer">
                        <i class="fa-solid fa-xmark text-[10px]"></i>
                    </button>
                `;
                chipsContainer.appendChild(chip);
            });
        }

        document.getElementById('dock-total-price').innerHTML = `${total.toFixed(2)} <span class="text-xs font-normal text-slate-400">MAD</span>`;

        const holdBtn = document.getElementById('btn-hold-seats');
        if (holdBtn) {
            holdBtn.disabled = (count === 0);
        }
    }

    function removeSelectedSeat(seatId) {
        selectedSeats.delete(seatId);
        renderSeatingPlan(sectionsData);
    }

    function showError(msg) {
        const banner = document.getElementById('selection-error');
        const text = document.getElementById('selection-error-text');
        text.innerText = msg;
        banner.classList.remove('hidden');
    }

    function hideError() {
        document.getElementById('selection-error').classList.add('hidden');
    }

    async function submitReservationHold() {
        if (selectedSeats.size === 0) return;

        const btn = document.getElementById('btn-hold-seats');
        const btnText = document.getElementById('btn-hold-text');
        const btnIcon = document.getElementById('btn-hold-icon');

        btn.disabled = true;
        btnText.innerText = "Verrouillage des places en cours...";
        btnIcon.className = "fa-solid fa-circle-notch fa-spin text-xs";
        hideError();

        const seatIds = Array.from(selectedSeats.keys());

        try {
            const response = await fetch(holdApiUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': window.csrfToken,
                },
                body: JSON.stringify({ seat_ids: seatIds })
            });

            const result = await response.json();

            if (response.ok && result.success) {
                // Success: Redirect to checkout with 10-min live countdown
                window.location.href = result.redirect_url;
            } else {
                // 409 Conflict or 422: Another user locked one of these seats!
                showError(result.message || "Certaines places sélectionnées ne sont plus disponibles.");
                // Immediately refresh map and remove conflicted seats
                if (result.unavailable_seat_ids) {
                    result.unavailable_seat_ids.forEach(id => selectedSeats.delete(id));
                }
                fetchSeatsStatus();
            }
        } catch (err) {
            console.error('Erreur réservation:', err);
            showError("Erreur de communication réseau. Veuillez vérifier votre connexion.");
        } finally {
            btn.disabled = (selectedSeats.size === 0);
            btnText.innerText = "Bloquer mes places (10 min)";
            btnIcon.className = "fa-solid fa-arrow-right text-xs";
        }
    }
</script>
@endpush
@endsection