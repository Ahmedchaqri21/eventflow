@extends('layouts.app')

@section('title', 'Console d\'Administration & Analytics — EventFlow')

@section('content')
<div class="py-10 bg-slate-950 min-h-screen">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

        <!-- Top Header & Period Selector -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 border-b border-slate-800 pb-6">
            <div>
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-rose-400">Supervision Plateforme & Analytics</span>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-500/10 text-rose-400 border border-rose-500/20">
                        <i class="fa-solid fa-shield-halved text-[9px]"></i> SuperAdmin
                    </span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-white font-display mt-1">Console d'Administration</h1>
                <p class="text-xs text-slate-400">Gouvernance générale, surveillance des flux financiers et métriques d'engagement</p>
            </div>

            <!-- Period Filter Switcher -->
            <div class="flex items-center gap-2 bg-slate-900 border border-slate-800 p-1.5 rounded-2xl self-start md:self-auto">
                <span class="text-[11px] font-semibold text-slate-400 px-2">Période :</span>
                @foreach ([7 => '7 jours', 14 => '14 jours', 30 => '30 jours', 90 => '90 jours'] as $pDays => $pLabel)
                    <a href="{{ route('admin.dashboard', ['days' => $pDays]) }}"
                       class="px-3 py-1.5 rounded-xl text-xs font-semibold transition {{ $selectedDays === $pDays ? 'bg-indigo-600 text-white shadow' : 'text-slate-400 hover:text-white hover:bg-slate-800' }}">
                        {{ $pLabel }}
                    </a>
                @endforeach
            </div>
        </div>

        <!-- 4 Global Financial & Volume KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <!-- Revenue Card -->
            <div class="bg-gradient-to-br from-indigo-950/40 via-slate-900 to-slate-900 border border-indigo-500/20 rounded-3xl p-5 shadow-xl space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-indigo-400 uppercase tracking-wider">Chiffre d'Affaires Global</span>
                    <div class="w-9 h-9 rounded-xl bg-indigo-500/10 text-indigo-400 border border-indigo-500/20 flex items-center justify-center text-sm">
                        <i class="fa-solid fa-coins"></i>
                    </div>
                </div>
                <p class="text-2xl font-black text-white font-display">
                    {{ number_format($stats['financial']['total_revenue'], 2) }} <span class="text-xs text-slate-400 font-normal">MAD</span>
                </p>
                <div class="flex items-center justify-between text-[11px] text-slate-400 pt-1 border-t border-slate-800/80">
                    <span>Ce mois : <strong class="text-emerald-400">{{ number_format($stats['financial']['revenue_this_month'], 2) }} MAD</strong></span>
                    <span>Panier : <strong class="text-slate-300">{{ number_format($stats['financial']['average_order_value'], 2) }} MAD</strong></span>
                </div>
            </div>

            <!-- Users Card -->
            <div class="bg-slate-900 border border-slate-800 rounded-3xl p-5 shadow-xl space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Comptes Utilisateurs</span>
                    <div class="w-9 h-9 rounded-xl bg-violet-500/10 text-violet-400 border border-violet-500/20 flex items-center justify-center text-sm">
                        <i class="fa-solid fa-users"></i>
                    </div>
                </div>
                <p class="text-2xl font-black text-white font-display">{{ $stats['users']['total'] }}</p>
                <div class="flex items-center justify-between text-[11px] text-slate-400 pt-1 border-t border-slate-800/80">
                    <span>Organisateurs : <strong class="text-indigo-400">{{ $stats['users']['organizers'] }}</strong></span>
                    <span>Spectateurs : <strong class="text-slate-300">{{ $stats['users']['customers'] }}</strong></span>
                </div>
            </div>

            <!-- Events Card -->
            <div class="bg-slate-900 border border-slate-800 rounded-3xl p-5 shadow-xl space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Événements Actifs</span>
                    <div class="w-9 h-9 rounded-xl bg-amber-500/10 text-amber-400 border border-amber-500/20 flex items-center justify-center text-sm">
                        <i class="fa-solid fa-calendar-days"></i>
                    </div>
                </div>
                <p class="text-2xl font-black text-white font-display">{{ $stats['events']['total'] }}</p>
                <div class="flex items-center justify-between text-[11px] text-slate-400 pt-1 border-t border-slate-800/80">
                    <span>Publiés : <strong class="text-emerald-400">{{ $stats['events']['published'] }}</strong></span>
                    <span>À venir : <strong class="text-slate-300">{{ $stats['events']['upcoming'] }}</strong></span>
                </div>
            </div>

            <!-- Tickets & Attendance Card -->
            <div class="bg-slate-900 border border-slate-800 rounded-3xl p-5 shadow-xl space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Billetterie & Entrées</span>
                    <div class="w-9 h-9 rounded-xl bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 flex items-center justify-center text-sm">
                        <i class="fa-solid fa-qrcode"></i>
                    </div>
                </div>
                <p class="text-2xl font-black text-emerald-400 font-display">
                    {{ $stats['tickets']['total_issued'] }} <span class="text-xs text-slate-400 font-normal">émis</span>
                </p>
                <div class="flex items-center justify-between text-[11px] text-slate-400 pt-1 border-t border-slate-800/80">
                    <span>Scannés : <strong class="text-emerald-400">{{ $stats['tickets']['checked_in'] }}</strong></span>
                    <span>Taux présence : <strong class="text-indigo-400">{{ $stats['tickets']['attendance_rate'] }}%</strong></span>
                </div>
            </div>
        </div>

        <!-- 2 Primary Analytics Charts -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Line Chart: Sales Trend (8 Cols) -->
            <div class="lg:col-span-8 bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-xl space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-800 pb-3">
                    <div>
                        <h2 class="text-base font-bold text-white flex items-center gap-2">
                            <i class="fa-solid fa-chart-line text-indigo-400"></i>
                            <span>Évolution des Recettes & Commandes</span>
                        </h2>
                        <p class="text-xs text-slate-400">Tendance quotidienne sur les {{ $selectedDays }} derniers jours</p>
                    </div>
                    <span class="text-[11px] px-2.5 py-1 rounded-full bg-slate-800 text-slate-300 font-mono">
                        {{ array_sum($salesTimeline['orders']) }} commande(s)
                    </span>
                </div>

                <div class="h-64 sm:h-72 w-full">
                    <canvas id="salesTimelineChart"></canvas>
                </div>
            </div>

            <!-- Doughnut Chart: Categories (4 Cols) -->
            <div class="lg:col-span-4 bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-xl space-y-4">
                <div class="border-b border-slate-800 pb-3">
                    <h2 class="text-base font-bold text-white flex items-center gap-2">
                        <i class="fa-solid fa-chart-pie text-violet-400"></i>
                        <span>Ventes par Catégorie</span>
                    </h2>
                    <p class="text-xs text-slate-400">Volume généré par type de spectacle</p>
                </div>

                <div class="h-60 sm:h-64 flex items-center justify-center">
                    <canvas id="categoryBreakdownChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Top 5 Events & Payment Gateway Performance -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Top Events Table (7 Cols) -->
            <div class="lg:col-span-7 bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                    <div>
                        <h3 class="text-base font-bold text-white flex items-center gap-2">
                            <i class="fa-solid fa-trophy text-amber-400"></i>
                            <span>Top Événements les Plus Populaires</span>
                        </h3>
                        <p class="text-xs text-slate-400">Classés par volume de recettes et fréquentation</p>
                    </div>
                    <a href="{{ route('events.index') }}" class="text-xs text-indigo-400 hover:text-indigo-300 font-semibold">Voir catalogue</a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="text-slate-500 uppercase tracking-wider text-[10px] border-b border-slate-800">
                            <tr>
                                <th class="pb-2.5">Événement</th>
                                <th class="pb-2.5">Organisateur</th>
                                <th class="pb-2.5 text-center">Places</th>
                                <th class="pb-2.5 text-right">Recette</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/60">
                            @forelse ($topEvents as $evt)
                                <tr class="hover:bg-slate-800/30 transition">
                                    <td class="py-3 pr-2">
                                        <div class="flex items-center gap-2.5">
                                            <img src="{{ $evt->image_url }}" alt="" class="w-9 h-9 rounded-lg object-cover border border-slate-800 flex-shrink-0">
                                            <div class="overflow-hidden">
                                                <p class="font-bold text-white truncate max-w-[200px]">{{ $evt->title }}</p>
                                                <p class="text-[10px] text-slate-400">{{ $evt->category->name }} — {{ $evt->venue->city }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3 text-slate-300">
                                        {{ $evt->organizer->name ?? 'N/A' }}
                                    </td>
                                    <td class="py-3 text-center">
                                        <span class="px-2 py-0.5 rounded-full bg-slate-800 text-emerald-400 font-bold font-mono">
                                            {{ $evt->tickets_sold_count ?? 0 }}
                                        </span>
                                    </td>
                                    <td class="py-3 text-right font-bold text-white font-mono">
                                        {{ number_format($evt->total_revenue ?? 0, 2) }} MAD
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-6 text-center text-slate-500">Aucun événement avec des ventes pour le moment.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Payment Gateway Stats Card (5 Cols) -->
            <div class="lg:col-span-5 bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-xl space-y-4">
                <div class="border-b border-slate-800 pb-3">
                    <h3 class="text-base font-bold text-white flex items-center gap-2">
                        <i class="fa-solid fa-shield-halved text-emerald-400"></i>
                        <span>Statistiques des Paiements</span>
                    </h3>
                    <p class="text-xs text-slate-400">Efficacité des transactions et taux de conversion bancaire</p>
                </div>

                <!-- Conversion Bar -->
                <div class="space-y-2 p-4 rounded-2xl bg-slate-950 border border-slate-800">
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-slate-300 font-semibold">Taux de Succès Bancaire</span>
                        <span class="font-black text-emerald-400 font-mono text-base">{{ $paymentStats['success_rate'] }}%</span>
                    </div>
                    <div class="w-full bg-slate-800 rounded-full h-2 overflow-hidden">
                        <div class="bg-gradient-to-r from-emerald-500 to-indigo-500 h-2 rounded-full transition-all duration-500" style="width: {{ $paymentStats['success_rate'] }}%"></div>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-3 text-center">
                    <div class="p-3 rounded-xl bg-slate-950/70 border border-emerald-500/20">
                        <span class="text-[10px] text-slate-400 block uppercase font-bold">Validées</span>
                        <span class="text-lg font-black text-emerald-400 font-mono">{{ $paymentStats['completed'] }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-950/70 border border-rose-500/20">
                        <span class="text-[10px] text-slate-400 block uppercase font-bold">Refusées</span>
                        <span class="text-lg font-black text-rose-400 font-mono">{{ $paymentStats['failed'] }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-950/70 border border-slate-800">
                        <span class="text-[10px] text-slate-400 block uppercase font-bold">En Cours</span>
                        <span class="text-lg font-black text-slate-300 font-mono">{{ $paymentStats['pending'] }}</span>
                    </div>
                </div>

                <div class="p-3.5 rounded-xl bg-slate-950/60 border border-slate-800 text-[11px] text-slate-400 space-y-1">
                    <div class="flex justify-between">
                        <span>Total réservations créées :</span>
                        <strong class="text-white">{{ $stats['reservations']['total'] }}</strong>
                    </div>
                    <div class="flex justify-between">
                        <span>Taux d'annulation global :</span>
                        <strong class="text-amber-400">{{ $stats['reservations']['cancellation_rate'] }}%</strong>
                    </div>
                    <div class="flex justify-between">
                        <span>Sécurité Idempotence :</span>
                        <strong class="text-emerald-400">100% active</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Orders & Users Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Recent Orders (7 Cols) -->
            <div class="lg:col-span-7 bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-xl space-y-4">
                <h3 class="text-base font-bold text-white flex items-center gap-2 border-b border-slate-800 pb-3">
                    <i class="fa-solid fa-clock-rotate-left text-indigo-400"></i>
                    <span>Dernières Commandes Passées</span>
                </h3>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="text-slate-500 uppercase tracking-wider text-[10px] border-b border-slate-800">
                            <tr>
                                <th class="pb-2">Réf.</th>
                                <th class="pb-2">Client</th>
                                <th class="pb-2">Événement</th>
                                <th class="pb-2">Montant</th>
                                <th class="pb-2 text-right">Statut</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/60">
                            @forelse ($recentOrders as $order)
                                <tr class="hover:bg-slate-800/30 transition">
                                    <td class="py-2.5 font-mono font-bold text-white">#{{ $order->reference }}</td>
                                    <td class="py-2.5 text-slate-300">{{ $order->user->name ?? 'Client' }}</td>
                                    <td class="py-2.5 text-slate-400 truncate max-w-[140px]">{{ $order->event->title ?? 'N/A' }}</td>
                                    <td class="py-2.5 font-mono font-bold text-white">{{ number_format($order->total_amount, 2) }} MAD</td>
                                    <td class="py-2.5 text-right">
                                        @if ($order->status === 'confirmed')
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-400">Payé</span>
                                        @elseif ($order->status === 'pending')
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/20 text-amber-400">En cours</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-800 text-slate-400">{{ $order->status }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-6 text-center text-slate-500">Aucune commande enregistrée.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Recent Users (5 Cols) -->
            <div class="lg:col-span-5 bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-xl space-y-4">
                <h3 class="text-base font-bold text-white flex items-center gap-2 border-b border-slate-800 pb-3">
                    <i class="fa-solid fa-user-plus text-indigo-400"></i>
                    <span>Dernières Inscriptions</span>
                </h3>

                <div class="space-y-2.5">
                    @foreach ($recentUsers as $u)
                        <div class="p-2.5 rounded-xl bg-slate-950 border border-slate-800 flex items-center justify-between text-xs">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-lg bg-indigo-600/20 text-indigo-300 font-bold flex items-center justify-center text-xs">
                                    {{ strtoupper(substr($u->name, 0, 1)) }}
                                </div>
                                <div>
                                    <p class="font-bold text-white leading-tight">{{ $u->name }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $u->email }}</p>
                                </div>
                            </div>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $u->role === 'organizer' ? 'bg-indigo-500/20 text-indigo-300' : 'bg-slate-800 text-slate-400' }}">
                                {{ $u->role }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Chart 1: Sales Timeline Line Chart
        const timelineData = @json($salesTimeline);
        const ctxTimeline = document.getElementById('salesTimelineChart').getContext('2d');

        const gradientRevenue = ctxTimeline.createLinearGradient(0, 0, 0, 300);
        gradientRevenue.addColorStop(0, 'rgba(99, 102, 241, 0.4)');
        gradientRevenue.addColorStop(1, 'rgba(99, 102, 241, 0.0)');

        new Chart(ctxTimeline, {
            type: 'line',
            data: {
                labels: timelineData.labels,
                datasets: [
                    {
                        label: 'Recettes (MAD)',
                        data: timelineData.revenue,
                        borderColor: '#6366f1',
                        backgroundColor: gradientRevenue,
                        borderWidth: 2.5,
                        fill: true,
                        tension: 0.35,
                        pointRadius: 3,
                        pointHoverRadius: 6,
                        pointBackgroundColor: '#818cf8',
                        yAxisID: 'y',
                    },
                    {
                        label: 'Commandes',
                        data: timelineData.orders,
                        borderColor: '#10b981',
                        borderWidth: 2,
                        borderDash: [4, 4],
                        pointRadius: 2,
                        tension: 0.2,
                        yAxisID: 'y1',
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: {
                        labels: { color: '#94a3b8', font: { family: 'Plus Jakarta Sans', size: 11 } }
                    },
                    tooltip: {
                        backgroundColor: '#090d16',
                        borderColor: '#334155',
                        borderWidth: 1,
                        padding: 10,
                        callbacks: {
                            label: function (context) {
                                if (context.dataset.yAxisID === 'y') {
                                    return context.dataset.label + ': ' + Number(context.raw).toLocaleString('fr-FR') + ' MAD';
                                }
                                return context.dataset.label + ': ' + context.raw;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { color: '#1e293b' },
                        ticks: { color: '#64748b', font: { size: 10 } }
                    },
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        grid: { color: '#1e293b' },
                        ticks: {
                            color: '#94a3b8',
                            font: { size: 10 },
                            callback: function (val) { return val + ' MAD'; }
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        grid: { drawOnChartArea: false },
                        ticks: { color: '#10b981', font: { size: 10 }, stepSize: 1 }
                    }
                }
            }
        });

        // Chart 2: Category Breakdown Doughnut Chart
        const catData = @json($categoryBreakdown);
        const ctxCategory = document.getElementById('categoryBreakdownChart').getContext('2d');

        new Chart(ctxCategory, {
            type: 'doughnut',
            data: {
                labels: catData.labels,
                datasets: [{
                    data: catData.revenue.some(v => v > 0) ? catData.revenue : [1],
                    backgroundColor: [
                        '#6366f1', '#10b981', '#f59e0b', '#ec4899', '#8b5cf6', '#06b6d4'
                    ],
                    borderWidth: 2,
                    borderColor: '#0f172a',
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { color: '#94a3b8', font: { family: 'Plus Jakarta Sans', size: 10 }, padding: 12 }
                    },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                return context.label + ': ' + Number(context.raw).toLocaleString('fr-FR') + ' MAD';
                            }
                        }
                    }
                },
                cutout: '65%'
            }
        });
    });
</script>
@endpush
@endsection
