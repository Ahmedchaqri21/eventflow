<footer class="bg-slate-950 border-t border-slate-800 text-slate-400 py-12 mt-auto">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-8">
            <!-- Brand Column -->
            <div class="space-y-4 md:col-span-1">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-indigo-600 flex items-center justify-center text-white">
                        <i class="fa-solid fa-ticket-simple text-sm"></i>
                    </div>
                    <span class="text-lg font-bold text-white tracking-tight">Event<span class="text-indigo-400">Flow</span></span>
                </div>
                <p class="text-xs leading-relaxed text-slate-400">
                    Plateforme d'élite de billetterie et réservation de places interactives pour événements culturels et sportifs de premier ordre.
                </p>
                <div class="flex items-center space-x-3 text-slate-400 pt-1">
                    <span class="w-8 h-8 rounded-full bg-slate-900 border border-slate-800 flex items-center justify-center text-xs hover:text-indigo-400 cursor-pointer"><i class="fa-brands fa-facebook-f"></i></span>
                    <span class="w-8 h-8 rounded-full bg-slate-900 border border-slate-800 flex items-center justify-center text-xs hover:text-indigo-400 cursor-pointer"><i class="fa-brands fa-x-twitter"></i></span>
                    <span class="w-8 h-8 rounded-full bg-slate-900 border border-slate-800 flex items-center justify-center text-xs hover:text-indigo-400 cursor-pointer"><i class="fa-brands fa-instagram"></i></span>
                    <span class="w-8 h-8 rounded-full bg-slate-900 border border-slate-800 flex items-center justify-center text-xs hover:text-indigo-400 cursor-pointer"><i class="fa-brands fa-linkedin-in"></i></span>
                </div>
            </div>

            <!-- Categories -->
            <div>
                <h4 class="text-sm font-semibold text-white uppercase tracking-wider mb-4">Catégories</h4>
                <ul class="space-y-2 text-xs">
                    <li><a href="{{ url('/events?category=sports') }}" class="hover:text-indigo-400 transition">Événements Sportifs</a></li>
                    <li><a href="{{ url('/events?category=concerts') }}" class="hover:text-indigo-400 transition">Concerts & Musique</a></li>
                    <li><a href="{{ url('/events?category=festivals') }}" class="hover:text-indigo-400 transition">Festivals Internationaux</a></li>
                    <li><a href="{{ url('/events?category=theatre') }}" class="hover:text-indigo-400 transition">Théâtre & Comédie</a></li>
                    <li><a href="{{ url('/events?category=conferences') }}" class="hover:text-indigo-400 transition">Conférences & Salons</a></li>
                </ul>
            </div>

            <!-- Plateforme -->
            <div>
                <h4 class="text-sm font-semibold text-white uppercase tracking-wider mb-4">Plateforme</h4>
                <ul class="space-y-2 text-xs">
                    <li><a href="{{ url('/events') }}" class="hover:text-indigo-400 transition">Tous les Événements</a></li>
                    <li><a href="{{ url('/#how-it-works') }}" class="hover:text-indigo-400 transition">Comment ça marche</a></li>
                    <li><a href="{{ Route::has('register') ? route('register') . '?role=organizer' : url('/register?role=organizer') }}" class="hover:text-indigo-400 transition">Devenir Organisateur</a></li>
                    <li><a href="#" class="hover:text-indigo-400 transition">Garantie & Sécurité</a></li>
                </ul>
            </div>

            <!-- Sécurité & Transparence -->
            <div>
                <h4 class="text-sm font-semibold text-white uppercase tracking-wider mb-4">Sécurité & Confiance</h4>
                <div class="space-y-3 text-xs">
                    <div class="flex items-center gap-2 text-emerald-400">
                        <i class="fa-solid fa-lock text-sm"></i>
                        <span class="text-slate-300">Paiements 100% Cryptés & Sécurisés</span>
                    </div>
                    <div class="flex items-center gap-2 text-indigo-400">
                        <i class="fa-solid fa-qrcode text-sm"></i>
                        <span class="text-slate-300">Billets QR Code Anti-Fraude</span>
                    </div>
                    <div class="flex items-center gap-2 text-amber-400">
                        <i class="fa-solid fa-shield-halved text-sm"></i>
                        <span class="text-slate-300">Sélection de Siège Garantie Zéro Conflit</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="pt-8 mt-8 border-t border-slate-900 flex flex-col md:flex-row items-center justify-between text-xs text-slate-500 gap-4">
            <p>&copy; {{ date('Y') }} EventFlow Technologies. Tous droits réservés.</p>
            <div class="flex space-x-6">
                <a href="#" class="hover:text-slate-400">Conditions Générales de Vente</a>
                <a href="#" class="hover:text-slate-400">Politique de Confidentialité</a>
                <a href="#" class="hover:text-slate-400">Mentions Légales</a>
            </div>
        </div>
    </div>
</footer>
