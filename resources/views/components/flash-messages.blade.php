@if (session('success'))
    <div id="flash-success" class="fixed bottom-5 right-5 z-50 flex items-center p-4 mb-4 text-xs font-semibold rounded-2xl bg-slate-900/95 border border-emerald-500/40 text-emerald-300 shadow-2xl backdrop-blur-xl transition-all duration-500 animate-slide-in max-w-md" role="alert">
        <div class="w-8 h-8 rounded-xl bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 flex items-center justify-center text-sm me-3 flex-shrink-0">
            <i class="fa-solid fa-circle-check"></i>
        </div>
        <span class="flex-grow text-slate-200 me-3">{{ session('success') }}</span>
        <button type="button" onclick="this.parentElement.remove()" class="p-1 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition" aria-label="Fermer">
            <i class="fa-solid fa-xmark text-sm"></i>
        </button>
    </div>
@endif

@if (session('error'))
    <div id="flash-error" class="fixed bottom-5 right-5 z-50 flex items-center p-4 mb-4 text-xs font-semibold rounded-2xl bg-slate-900/95 border border-rose-500/40 text-rose-300 shadow-2xl backdrop-blur-xl transition-all duration-500 animate-slide-in max-w-md" role="alert">
        <div class="w-8 h-8 rounded-xl bg-rose-500/20 text-rose-400 border border-rose-500/30 flex items-center justify-center text-sm me-3 flex-shrink-0">
            <i class="fa-solid fa-circle-exclamation"></i>
        </div>
        <span class="flex-grow text-slate-200 me-3">{{ session('error') }}</span>
        <button type="button" onclick="this.parentElement.remove()" class="p-1 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition" aria-label="Fermer">
            <i class="fa-solid fa-xmark text-sm"></i>
        </button>
    </div>
@endif

@if (session('warning'))
    <div id="flash-warning" class="fixed bottom-5 right-5 z-50 flex items-center p-4 mb-4 text-xs font-semibold rounded-2xl bg-slate-900/95 border border-amber-500/40 text-amber-300 shadow-2xl backdrop-blur-xl transition-all duration-500 animate-slide-in max-w-md" role="alert">
        <div class="w-8 h-8 rounded-xl bg-amber-500/20 text-amber-400 border border-amber-500/30 flex items-center justify-center text-sm me-3 flex-shrink-0">
            <i class="fa-solid fa-triangle-exclamation"></i>
        </div>
        <span class="flex-grow text-slate-200 me-3">{{ session('warning') }}</span>
        <button type="button" onclick="this.parentElement.remove()" class="p-1 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition" aria-label="Fermer">
            <i class="fa-solid fa-xmark text-sm"></i>
        </button>
    </div>
@endif

@if (session('info'))
    <div id="flash-info" class="fixed bottom-5 right-5 z-50 flex items-center p-4 mb-4 text-xs font-semibold rounded-2xl bg-slate-900/95 border border-indigo-500/40 text-indigo-300 shadow-2xl backdrop-blur-xl transition-all duration-500 animate-slide-in max-w-md" role="alert">
        <div class="w-8 h-8 rounded-xl bg-indigo-500/20 text-indigo-400 border border-indigo-500/30 flex items-center justify-center text-sm me-3 flex-shrink-0">
            <i class="fa-solid fa-circle-info"></i>
        </div>
        <span class="flex-grow text-slate-200 me-3">{{ session('info') }}</span>
        <button type="button" onclick="this.parentElement.remove()" class="p-1 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition" aria-label="Fermer">
            <i class="fa-solid fa-xmark text-sm"></i>
        </button>
    </div>
@endif

@if ($errors->any())
    <div id="flash-validation" class="fixed bottom-5 right-5 z-50 max-w-md p-4 mb-4 text-xs font-medium rounded-2xl bg-slate-900/95 border border-rose-500/40 text-rose-300 shadow-2xl backdrop-blur-xl animate-slide-in" role="alert">
        <div class="flex items-center justify-between mb-2">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-circle-xmark text-rose-400 text-sm"></i>
                <span class="font-bold text-white">Veuillez corriger les erreurs suivantes :</span>
            </div>
            <button type="button" onclick="this.parentElement.parentElement.remove()" class="p-1 rounded text-slate-400 hover:text-white" aria-label="Fermer">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <ul class="list-disc list-inside ps-1 space-y-1 text-slate-300 text-[11px]">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<script>
    setTimeout(() => {
        ['flash-success', 'flash-error', 'flash-warning', 'flash-info'].forEach(id => {
            const el = document.getElementById(id);
            if (el) {
                el.style.opacity = '0';
                el.style.transform = 'translateY(12px)';
                setTimeout(() => el.remove(), 400);
            }
        });
    }, 6000);
</script>
