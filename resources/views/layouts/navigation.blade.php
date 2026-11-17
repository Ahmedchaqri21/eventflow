<nav class="bg-slate-900/90 backdrop-blur-xl border-b border-slate-800 text-white sticky top-0 z-40">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">
            <!-- Brand Logo -->
            <div class="flex items-center gap-3">
                <a href="{{ url('/') }}" class="flex items-center gap-2.5 group">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-indigo-600 via-indigo-500 to-violet-500 flex items-center justify-center text-white shadow-lg shadow-indigo-500/30 group-hover:scale-105 transition-all">
                        <i class="fa-solid fa-ticket-simple text-base"></i>
                    </div>
                    <span class="text-xl font-bold tracking-tight bg-gradient-to-r from-white via-slate-100 to-indigo-200 bg-clip-text text-transparent font-display">
                        Event<span class="text-indigo-400">Flow</span>
                    </span>
                </a>

                <!-- Desktop Primary Links -->
                <div class="hidden md:flex items-center space-x-1 ms-8">
                    <a href="{{ url('/') }}" class="px-3 py-1.5 rounded-xl text-xs font-semibold {{ request()->is('/') ? 'text-indigo-300 bg-indigo-600/10 border border-indigo-500/30' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }} transition">
                        <i class="fa-solid fa-house me-1.5 text-xs opacity-70"></i>Accueil
                    </a>
                    <a href="{{ url('/events') }}" class="px-3 py-1.5 rounded-xl text-xs font-semibold {{ request()->is('events*') ? 'text-indigo-300 bg-indigo-600/10 border border-indigo-500/30' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }} transition">
                        <i class="fa-solid fa-calendar-days me-1.5 text-xs opacity-70"></i>Événements
                    </a>
                </div>
            </div>

            <!-- Right Actions (Auth & Dashboards) -->
            <div class="hidden md:flex items-center gap-3">
                @auth
                    <!-- Role-based Shortcuts -->
                    @if (Auth::user()->role === 'admin')
                        <a href="{{ url('/admin/dashboard') }}" class="px-3.5 py-1.5 rounded-xl text-xs font-bold bg-rose-500/15 text-rose-300 border border-rose-500/30 hover:bg-rose-500/25 transition flex items-center gap-1.5">
                            <i class="fa-solid fa-shield-halved text-[11px]"></i> Panel Admin
                        </a>
                    @elseif (Auth::user()->role === 'organizer')
                        <a href="{{ url('/organizer/dashboard') }}" class="px-3.5 py-1.5 rounded-xl text-xs font-bold bg-indigo-500/15 text-indigo-300 border border-indigo-500/30 hover:bg-indigo-500/25 transition flex items-center gap-1.5">
                            <i class="fa-solid fa-chart-pie text-[11px]"></i> Espace Organisateur
                        </a>
                        <a href="{{ url('/organizer/scanner') }}" class="px-3 py-1.5 rounded-xl text-xs font-bold bg-emerald-500/15 text-emerald-300 border border-emerald-500/30 hover:bg-emerald-500/25 transition flex items-center gap-1.5">
                            <i class="fa-solid fa-qrcode text-[11px]"></i> Scanner
                        </a>
                    @else
                        <a href="{{ url('/customer/tickets') }}" class="px-3 py-1.5 rounded-xl text-xs font-bold bg-indigo-500/15 text-indigo-300 border border-indigo-500/30 hover:bg-indigo-500/25 transition flex items-center gap-1.5">
                            <i class="fa-solid fa-ticket text-[11px]"></i> Mes Billets
                        </a>
                    @endif

                    <!-- User Dropdown Menu -->
                    <div class="relative group" id="user-menu-dropdown">
                        <button type="button" aria-haspopup="true" class="flex items-center gap-2 p-1.5 rounded-xl bg-slate-950 border border-slate-800 hover:border-slate-700 transition cursor-pointer">
                            <div class="w-7 h-7 rounded-lg bg-indigo-600 text-white font-bold flex items-center justify-center text-xs shadow">
                                {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                            </div>
                            <span class="text-xs font-semibold text-slate-200 ps-1 pe-2 max-w-[130px] truncate">{{ Auth::user()->name }}</span>
                            <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 group-hover:rotate-180 transition-transform"></i>
                        </button>

                        <div class="absolute right-0 mt-2 w-56 bg-slate-900/95 backdrop-blur-xl rounded-2xl shadow-2xl border border-slate-800 py-2 hidden group-hover:block transition-all z-50">
                            <div class="px-4 py-2.5 border-b border-slate-800 text-xs">
                                <p class="text-[10px] uppercase font-bold tracking-wider text-slate-500">Connecté en tant que</p>
                                <p class="font-bold text-white truncate mt-0.5">{{ Auth::user()->email }}</p>
                                <span class="inline-block mt-1 px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-slate-800 text-indigo-300 border border-slate-700">
                                    {{ Auth::user()->role }}
                                </span>
                            </div>

                            @if (Auth::user()->role === 'customer')
                                <a href="{{ route('customer.tickets') }}" class="block px-4 py-2 text-xs text-slate-300 hover:bg-slate-800 hover:text-white transition">
                                    <i class="fa-solid fa-ticket me-2 text-indigo-400 text-xs"></i>Mes Billets Électroniques
                                </a>
                                <a href="{{ route('customer.orders') }}" class="block px-4 py-2 text-xs text-slate-300 hover:bg-slate-800 hover:text-white transition">
                                    <i class="fa-solid fa-receipt me-2 text-indigo-400 text-xs"></i>Mes Commandes
                                </a>
                            @elseif (Auth::user()->role === 'organizer')
                                <a href="{{ route('organizer.dashboard') }}" class="block px-4 py-2 text-xs text-slate-300 hover:bg-slate-800 hover:text-white transition">
                                    <i class="fa-solid fa-chart-pie me-2 text-indigo-400 text-xs"></i>Tableau de Bord
                                </a>
                                <a href="{{ route('organizer.events.index') }}" class="block px-4 py-2 text-xs text-slate-300 hover:bg-slate-800 hover:text-white transition">
                                    <i class="fa-solid fa-calendar me-2 text-indigo-400 text-xs"></i>Mes Événements
                                </a>
                                <a href="{{ route('organizer.scanner') }}" class="block px-4 py-2 text-xs text-slate-300 hover:bg-slate-800 hover:text-white transition">
                                    <i class="fa-solid fa-qrcode me-2 text-emerald-400 text-xs"></i>Scanner d'Entrée
                                </a>
                            @elseif (Auth::user()->role === 'admin')
                                <a href="{{ route('admin.dashboard') }}" class="block px-4 py-2 text-xs text-slate-300 hover:bg-slate-800 hover:text-white transition">
                                    <i class="fa-solid fa-shield-halved me-2 text-rose-400 text-xs"></i>Console Admin
                                </a>
                            @endif

                            <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-xs text-slate-300 hover:bg-slate-800 hover:text-white transition">
                                <i class="fa-solid fa-user-gear me-2 text-slate-400 text-xs"></i>Mon Profil
                            </a>

                            <div class="border-t border-slate-800/80 my-1"></div>

                            <form method="POST" action="{{ route('logout') }}" class="block">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 text-xs text-rose-400 hover:bg-rose-500/10 transition cursor-pointer">
                                    <i class="fa-solid fa-right-from-bracket me-2 text-xs"></i>Déconnexion
                                </button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-200 hover:text-white hover:bg-slate-800/60 transition">
                        <i class="fa-solid fa-right-to-bracket me-1.5 text-xs"></i>Connexion
                    </a>
                    <a href="{{ route('register') }}" class="px-4 py-2 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-500 text-white shadow-lg shadow-indigo-600/30 transition">
                        <i class="fa-solid fa-user-plus me-1.5 text-xs"></i>Inscription
                    </a>
                @endauth
            </div>

            <!-- Mobile Hamburger Button -->
            <div class="flex md:hidden">
                <button type="button" aria-label="Menu principal" onclick="document.getElementById('mobile-menu').classList.toggle('hidden')" class="p-2 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition">
                    <i class="fa-solid fa-bars text-lg"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Mobile Drawer Navigation -->
    <div id="mobile-menu" class="hidden md:hidden border-t border-slate-800 bg-slate-900/98 px-4 pt-3 pb-5 space-y-2 backdrop-blur-2xl">
        <a href="{{ url('/') }}" class="block px-3 py-2 rounded-xl text-xs font-medium text-slate-200 hover:bg-slate-800">
            <i class="fa-solid fa-house me-2 text-indigo-400"></i>Accueil
        </a>
        <a href="{{ url('/events') }}" class="block px-3 py-2 rounded-xl text-xs font-medium text-slate-200 hover:bg-slate-800">
            <i class="fa-solid fa-calendar-days me-2 text-indigo-400"></i>Tous les Événements
        </a>

        @auth
            <div class="pt-3 border-t border-slate-800 space-y-1">
                <div class="px-3 py-1 text-[11px] text-slate-400">
                    Connecté : <strong class="text-white">{{ Auth::user()->name }}</strong> ({{ Auth::user()->role }})
                </div>

                @if (Auth::user()->role === 'admin')
                    <a href="{{ url('/admin/dashboard') }}" class="block px-3 py-2 rounded-xl text-xs font-semibold text-rose-300 hover:bg-slate-800">
                        <i class="fa-solid fa-shield-halved me-2"></i>Console Admin
                    </a>
                @elseif (Auth::user()->role === 'organizer')
                    <a href="{{ url('/organizer/dashboard') }}" class="block px-3 py-2 rounded-xl text-xs font-semibold text-indigo-300 hover:bg-slate-800">
                        <i class="fa-solid fa-chart-pie me-2"></i>Tableau de Bord
                    </a>
                    <a href="{{ url('/organizer/scanner') }}" class="block px-3 py-2 rounded-xl text-xs font-semibold text-emerald-300 hover:bg-slate-800">
                        <i class="fa-solid fa-qrcode me-2"></i>Scanner d'Entrée
                    </a>
                @else
                    <a href="{{ url('/customer/tickets') }}" class="block px-3 py-2 rounded-xl text-xs font-semibold text-indigo-300 hover:bg-slate-800">
                        <i class="fa-solid fa-ticket me-2"></i>Mes Billets
                    </a>
                    <a href="{{ url('/customer/orders') }}" class="block px-3 py-2 rounded-xl text-xs font-semibold text-slate-300 hover:bg-slate-800">
                        <i class="fa-solid fa-receipt me-2"></i>Mes Commandes
                    </a>
                @endif

                <a href="{{ route('profile.edit') }}" class="block px-3 py-2 rounded-xl text-xs text-slate-300 hover:bg-slate-800">
                    <i class="fa-solid fa-user-gear me-2 text-slate-400"></i>Mon Profil
                </a>

                <form method="POST" action="{{ route('logout') }}" class="mt-2 pt-2 border-t border-slate-800">
                    @csrf
                    <button type="submit" class="w-full text-left px-3 py-2 rounded-xl text-xs font-semibold text-rose-400 hover:bg-rose-500/10">
                        <i class="fa-solid fa-right-from-bracket me-2"></i>Déconnexion
                    </button>
                </form>
            </div>
        @else
            <div class="pt-3 border-t border-slate-800 flex flex-col gap-2">
                <a href="{{ route('login') }}" class="text-center px-4 py-2.5 rounded-xl text-xs font-semibold bg-slate-800 text-white">Connexion</a>
                <a href="{{ route('register') }}" class="text-center px-4 py-2.5 rounded-xl text-xs font-bold bg-indigo-600 text-white">Inscription</a>
            </div>
        @endauth
    </div>
</nav>
