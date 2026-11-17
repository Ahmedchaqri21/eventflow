@extends('layouts.app')

@section('title', 'Espace Organisateur & Analytics — EventFlow')

@section('content')
<div class="py-10 bg-slate-950 min-h-screen">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

        <!-- Top Header & Action Controls -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 border-b border-slate-800 pb-6">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-indigo-400">Espace Organisateur & Pilotage</span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-white font-display mt-1">{{ $user->name }}</h1>
                <p class="text-xs text-slate-400">Suivi des jauges en temps réel, taux d'occupation et gestion des réservations</p>
            </div>

            <!-- Top Actions -->
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('organizer.export.reservations', request()->query()) }}" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-slate-200 border border-slate-800 hover:border-slate-700 text-xs font-semibold transition flex items-center gap-2">
                    <i class="fa-solid fa-file-csv text-emerald-400 text-sm"></i>
                    <span>Exporter CSV</span>
                </a>
                <a href="{{ route('organizer.scanner') }}" class="px-4 py-2 rounded-xl bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 text-xs font-semibold transition flex items-center gap-2">
                    <i class="fa-solid fa-qrcode text-sm"></i>
                    <span>Poste Scanner</span>
                </a>
                <a href="{{ route('organizer.events.create') }}" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold shadow-lg shadow-indigo-600/30 transition flex items-center gap-2">
                    <i class="fa-solid fa-plus text-xs"></i>
                    <span>Nouvel Événement</span>
                </a>
            </div>
        </div>

        <!-- 4 Operational KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <!-- Revenue Card -->
            <div class="bg-gradient-to-br from-indigo-950/40 via-slate-900 to-slate-900 border border-indigo-500/20 rounded-3xl p-5 shadow-xl space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-indigo-400 uppercase tracking-wider">Recettes Encaissées</span>
                    <div class="w-9 h-9 rounded-xl bg-indigo-500/10 text-indigo-400 border border-indigo-500/20 flex items-center justify-center text-sm">
                        <i class="fa-solid fa-coins"></i>
                    </div>
                </div>
                <p class="text-2xl font-black text-white font-display">
                    {{ number_format($stats['total_revenue'], 2) }} <span class="text-xs text-slate-400 font-normal">MAD</span>
                </p>
                <div class="flex items-center justify-between text-[11px] text-slate-400 pt-1 border-t border-slate-800/80">
                    <span>Ce mois : <strong class="text-emerald-400">{{ number_format($stats['revenue_this_month'], 2) }} MAD</strong></span>
                    <span>Confirmées : <strong class="text-slate-300">{{ $stats['reservations_confirmed'] }}</strong></span>
                </div>
            </div>

            <!-- Tickets Sold Card -->
            <div class="bg-slate-900 border border-slate-800 rounded-3xl p-5 shadow-xl space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Places Vendues</span>
                    <div class="w-9 h-9 rounded-xl bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 flex items-center justify-center text-sm">
                        <i class="fa-solid fa-ticket"></i>
                    </div>
                </div>
                <p class="text-2xl font-black text-emerald-400 font-display">
                    {{ $stats['booked_seats'] }} <span class="text-xs text-slate-400 font-normal">/ {{ $stats['total_seats'] }}</span>
                </p>
                <div class="flex items-center justify-between text-[11px] text-slate-400 pt-1 border-t border-slate-800/80">
                    <span>Disponibles : <strong class="text-slate-300">{{ $stats['available_seats'] }}</strong></span>
                    <span>Scannées : <strong class="text-emerald-400">{{ $stats['tickets_checked_in'] }}</strong></span>
                </div>
            </div>

            <!-- Global Fill Rate Card -->
            <div class="bg-slate-900 border border-slate-800 rounded-3xl p-5 shadow-xl space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Taux de Remplissage</span>
                    <div class="w-9 h-9 rounded-xl bg-amber-500/10 text-amber-400 border border-amber-500/20 flex items-center justify-center text-sm">
                        <i class="fa-solid fa-chart-pie"></i>
                    </div>
                </div>
                <p class="text-2xl font-black text-amber-400 font-display">{{ $stats['fill_rate'] }}%</p>
                <div class="w-full bg-slate-800 rounded-full h-1.5 mt-1 overflow-hidden">
                    <div class="bg-amber-400 h-1.5 rounded-full transition-all duration-500" style="width: {{ $stats['fill_rate'] }}%"></div>
                </div>
                <p class="text-[10px] text-slate-500 pt-0.5">Moyenne pondérée sur vos salles</p>
            </div>

            <!-- Events Count Card -->
            <div class="bg-slate-900 border border-slate-800 rounded-3xl p-5 shadow-xl space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Mes Événements</span>
                    <div class="w-9 h-9 rounded-xl bg-violet-500/10 text-violet-400 border border-violet-500/20 flex items-center justify-center text-sm">
                        <i class="fa-solid fa-calendar-check"></i>
                    </div>
                </div>
                <p class="text-2xl font-black text-white font-display">{{ $stats['events_count'] }}</p>
                <div class="flex items-center justify-between text-[11px] text-slate-400 pt-1 border-t border-slate-800/80">
                    <span>Publiés : <strong class="text-emerald-400">{{ $stats['published_count'] }}</strong></span>
                    <span>Brouillons : <strong class="text-slate-400">{{ $stats['draft_count'] }}</strong></span>
                </div>
            </div>
        </div>

        <!-- 2 Visual Charts: Sales Evolution & Fill Rate Comparison -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Line Chart: Sales Trend (7 Cols) -->
            <div class="lg:col-span-7 bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                    <div>
                        <h2 class="text-base font-bold text-white flex items-center gap-2">
                            <i class="fa-solid fa-chart-line text-indigo-400"></i>
                            <span>Évolution des Ventes (30 Derniers Jours)</span>
                        </h2>
                        <p class="text-xs text-slate-400">Recettes quotidiennes générées par vos événements</p>
                    </div>
                </div>

                <div class="h-64 sm:h-72 w-full">
                    <canvas id="organizerTimelineChart"></canvas>
                </div>
            </div>

            <!-- Bar Chart: Fill Rate Per Event (5 Cols) -->
            <div class="lg:col-span-5 bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-xl space-y-4">
                <div class="border-b border-slate-800 pb-3">
                    <h2 class="text-base font-bold text-white flex items-center gap-2">
                        <i class="fa-solid fa-bars-progress text-amber-400"></i>
                        <span>Taux de Remplissage par Événement</span>
                    </h2>
                    <p class="text-xs text-slate-400">Comparaison du taux d'occupation (%)</p>
                </div>

                <div class="h-64 sm:h-72 w-full">
                    <canvas id="organizerFillRateChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Performance by Event Table -->
        <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <div>
                    <h3 class="text-base font-bold text-white flex items-center gap-2">
                        <i class="fa-solid fa-list-check text-indigo-400"></i>
                        <span>Performance Détaillée par Événement</span>
                    </h3>
                    <p class="text-xs text-slate-400">Jauges, spectateurs enregistrés et chiffre d'affaires par spectacle</p>
                </div>
                <a href="{{ route('organizer.events.index') }}" class="text-xs text-indigo-400 hover:text-indigo-300 font-semibold">
                    Gérer le catalogue complet
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-950/70 text-slate-400 uppercase tracking-wider text-[10px] border-b border-slate-800">
                        <tr>
                            <th class="py-3 px-4">Événement</th>
                            <th class="py-3 px-4">Date & Salle</th>
                            <th class="py-3 px-4 text-center">Places Vendues</th>
                            <th class="py-3 px-4">Remplissage</th>
                            <th class="py-3 px-4 text-right">Recette (MAD)</th>
                            <th class="py-3 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60">
                        @forelse ($eventsPerformance as $evt)
                            <tr class="hover:bg-slate-800/30 transition">
                                <td class="py-3 px-4 font-bold text-white">
                                    <div class="flex items-center gap-2.5">
                                        <img src="{{ $evt->image_url }}" alt="" class="w-9 h-9 rounded-lg object-cover border border-slate-800">
                                        <div>
                                            <p class="font-bold text-white">{{ $evt->title }}</p>
                                            <span class="text-[10px] text-indigo-400 font-normal">{{ $evt->category->name }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-slate-300">
                                    <p>{{ $evt->start_time->format('d/m/Y à H:i') }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $evt->venue->name }} ({{ $evt->venue->city }})</p>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <span class="font-bold text-emerald-400 font-mono">{{ $evt->booked_seats_count }}</span>
                                    <span class="text-slate-500 font-normal text-[11px]">/ {{ $evt->total_seats_count }}</span>
                                </td>
                                <td class="py-3 px-4 w-44">
                                    <div class="flex items-center justify-between text-[11px] mb-1">
                                        <span class="font-bold text-white font-mono">{{ $evt->fill_rate }}%</span>
                                        <span class="text-[10px] text-slate-500">{{ $evt->total_seats_count - $evt->booked_seats_count }} rest.</span>
                                    </div>
                                    <div class="w-full bg-slate-800 rounded-full h-1.5 overflow-hidden">
                                        <div class="bg-gradient-to-r from-indigo-500 to-emerald-400 h-1.5 rounded-full" style="width: {{ min(100, $evt->fill_rate) }}%"></div>
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-right font-black text-white font-mono">
                                    {{ number_format($evt->total_revenue ?? 0, 2) }}
                                </td>
                                <td class="py-3 px-4 text-right space-x-1.5">
                                    <a href="{{ route('events.seats', $evt->slug) }}" class="p-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300" title="Plan de salle">
                                        <i class="fa-solid fa-chair text-xs"></i>
                                    </a>
                                    <a href="{{ route('organizer.events.edit', $evt->id) }}" class="p-1.5 rounded-lg bg-indigo-600/20 hover:bg-indigo-600 text-indigo-300 hover:text-white" title="Modifier">
                                        <i class="fa-solid fa-pen text-xs"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-slate-500">
                                    Aucun événement créé pour le moment.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Reservations History Section (Strictly Isolated to Organizer's Events) -->
        <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-xl space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-800 pb-4">
                <div>
                    <h3 class="text-base font-bold text-white flex items-center gap-2">
                        <i class="fa-solid fa-receipt text-indigo-400"></i>
                        <span>Historique des Réservations & Ventes</span>
                    </h3>
                    <p class="text-xs text-slate-400">Commandes passées exclusivement sur vos événements (Isolation RBAC)</p>
                </div>

                <!-- Filters Form -->
                <form action="{{ route('organizer.dashboard') }}" method="GET" class="flex flex-wrap items-center gap-2">
                    <select name="event_id" onchange="this.form.submit()" class="bg-slate-950 border border-slate-800 text-white text-xs rounded-xl px-3 py-1.5 outline-none">
                        <option value="">Tous mes événements</option>
                        @foreach ($organizerEvents as $oe)
                            <option value="{{ $oe->id }}" {{ $selectedEventId == $oe->id ? 'selected' : '' }}>{{ $oe->title }}</option>
                        @endforeach
                    </select>

                    <select name="status" onchange="this.form.submit()" class="bg-slate-950 border border-slate-800 text-white text-xs rounded-xl px-3 py-1.5 outline-none">
                        <option value="">Tous les statuts</option>
                        <option value="confirmed" {{ $selectedStatus === 'confirmed' ? 'selected' : '' }}>Confirmée</option>
                        <option value="pending" {{ $selectedStatus === 'pending' ? 'selected' : '' }}>En attente</option>
                        <option value="cancelled" {{ $selectedStatus === 'cancelled' ? 'selected' : '' }}>Annulée</option>
                    </select>

                    @if ($selectedEventId || $selectedStatus)
                        <a href="{{ route('organizer.dashboard') }}" class="text-xs text-rose-400 hover:underline px-1">Réinitialiser</a>
                    @endif
                </form>
            </div>

            <!-- Orders Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-950/70 text-slate-400 uppercase tracking-wider text-[10px] border-b border-slate-800">
                        <tr>
                            <th class="py-3 px-4">Commande</th>
                            <th class="py-3 px-4">Spectateur</th>
                            <th class="py-3 px-4">Événement</th>
                            <th class="py-3 px-4">Places</th>
                            <th class="py-3 px-4">Montant</th>
                            <th class="py-3 px-4">Date</th>
                            <th class="py-3 px-4 text-right">Statut</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60">
                        @forelse ($reservations as $res)
                            <tr class="hover:bg-slate-800/30 transition">
                                <td class="py-3 px-4 font-mono font-bold text-white">#{{ $res->reference }}</td>
                                <td class="py-3 px-4">
                                    <p class="font-bold text-slate-200">{{ $res->user->name ?? 'N/A' }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $res->user->email ?? '' }}</p>
                                </td>
                                <td class="py-3 px-4 text-slate-300 font-semibold">{{ $res->event->title ?? 'N/A' }}</td>
                                <td class="py-3 px-4">
                                    <span class="px-2 py-0.5 rounded-full bg-slate-800 text-indigo-300 font-bold font-mono">
                                        {{ $res->items->count() }} place(s)
                                    </span>
                                </td>
                                <td class="py-3 px-4 font-bold text-white font-mono">{{ number_format($res->total_amount, 2) }} MAD</td>
                                <td class="py-3 px-4 text-slate-400">{{ $res->created_at->format('d/m/Y H:i') }}</td>
                                <td class="py-3 px-4 text-right">
                                    @if ($res->status === 'confirmed')
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-400">Payé</span>
                                    @elseif ($res->status === 'pending')
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/20 text-amber-400">Attente</span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-800 text-slate-400">{{ $res->status }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-slate-500">
                                    Aucune réservation ne correspond à vos filtres.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="pt-2">
                {{ $reservations->links() }}
            </div>
        </div>

    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Organizer Timeline Area Chart
        const timelineData = @json($salesTimeline);
        const ctxTimeline = document.getElementById('organizerTimelineChart').getContext('2d');

        const gradientRev = ctxTimeline.createLinearGradient(0, 0, 0, 300);
        gradientRev.addColorStop(0, 'rgba(16, 185, 129, 0.4)');
        gradientRev.addColorStop(1, 'rgba(16, 185, 129, 0.0)');

        new Chart(ctxTimeline, {
            type: 'line',
            data: {
                labels: timelineData.labels,
                datasets: [{
                    label: 'Recettes (MAD)',
                    data: timelineData.revenue,
                    borderColor: '#10b981',
                    backgroundColor: gradientRev,
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.35,
                    pointRadius: 3,
                    pointHoverRadius: 6,
                    pointBackgroundColor: '#34d399',
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#090d16',
                        borderColor: '#334155',
                        borderWidth: 1,
                        callbacks: {
                            label: function (c) { return 'Recettes : ' + Number(c.raw).toLocaleString('fr-FR') + ' MAD'; }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { color: '#1e293b' },
                        ticks: { color: '#64748b', font: { size: 10 } }
                    },
                    y: {
                        grid: { color: '#1e293b' },
                        ticks: {
                            color: '#94a3b8',
                            font: { size: 10 },
                            callback: function (v) { return v + ' MAD'; }
                        }
                    }
                }
            }
        });

        // Fill Rate Horizontal Bar Chart
        const eventsPerf = @json($eventsPerformance);
        const eventTitles = eventsPerf.map(e => e.title.length > 20 ? e.title.substring(0, 20) + '...' : e.title);
        const fillRates = eventsPerf.map(e => e.fill_rate);

        const ctxFill = document.getElementById('organizerFillRateChart').getContext('2d');
        new Chart(ctxFill, {
            type: 'bar',
            data: {
                labels: eventTitles.length > 0 ? eventTitles : ['Aucun événement'],
                datasets: [{
                    label: 'Taux de Remplissage (%)',
                    data: fillRates.length > 0 ? fillRates : [0],
                    backgroundColor: '#6366f1',
                    borderRadius: 6,
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function (c) { return 'Remplissage : ' + c.raw + '%'; }
                        }
                    }
                },
                scales: {
                    x: {
                        max: 100,
                        grid: { color: '#1e293b' },
                        ticks: { color: '#64748b', callback: function (v) { return v + '%'; } }
                    },
                    y: {
                        grid: { display: false },
                        ticks: { color: '#cbd5e1', font: { size: 10 } }
                    }
                }
            }
        });
    });
</script>
@endpush
@endsection
