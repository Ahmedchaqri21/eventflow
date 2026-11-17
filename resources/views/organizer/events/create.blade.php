@extends('layouts.app')

@section('title', 'Créer un Événement — Espace Organisateur')

@section('content')
<div class="py-10 bg-slate-950 min-h-screen">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

        <!-- Header -->
        <div class="border-b border-slate-800 pb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <a href="{{ route('organizer.events.index') }}" class="text-xs text-indigo-400 hover:text-indigo-300 transition inline-flex items-center gap-1.5 mb-2">
                    <i class="fa-solid fa-arrow-left text-[10px]"></i>
                    <span>Retour à mes événements</span>
                </a>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-white font-display mt-0.5">Créer un Nouvel Événement</h1>
                <p class="text-xs text-slate-400">Renseignez les détails du spectacle et générez le plan des places assises</p>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-indigo-500/10 text-indigo-400 border border-indigo-500/20 self-start sm:self-auto">
                <i class="fa-solid fa-magic-wand-sparkles text-[10px] me-1"></i> Générateur de Plan
            </span>
        </div>

        <form action="{{ route('organizer.events.store') }}" method="POST" enctype="multipart/form-data" class="space-y-8">
            @csrf

            <!-- Section 1 : Informations Générales -->
            <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 sm:p-8 space-y-6 shadow-xl">
                <h3 class="text-base sm:text-lg font-bold text-white flex items-center gap-2 border-b border-slate-800 pb-3">
                    <div class="w-8 h-8 rounded-lg bg-indigo-600/20 text-indigo-400 flex items-center justify-center text-sm">
                        <i class="fa-solid fa-file-lines"></i>
                    </div>
                    <span>Informations Générales</span>
                </h3>

                <div>
                    <label for="title" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Titre de l'événement</label>
                    <input id="title" name="title" type="text" required value="{{ old('title') }}" placeholder="Ex: Grand Concert Symphonique Andalou"
                        class="w-full px-4 py-3 bg-slate-950 border @error('title') border-rose-500 @else border-slate-800 @enderror rounded-xl text-sm text-white focus:outline-none focus:border-indigo-500 transition shadow-inner">
                    @error('title')
                        <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div>
                        <label for="category_id" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Catégorie</label>
                        <select id="category_id" name="category_id" required class="w-full px-4 py-3 bg-slate-950 border border-slate-800 rounded-xl text-sm text-slate-200 focus:outline-none focus:border-indigo-500 transition shadow-inner">
                            <option value="">Sélectionnez une catégorie</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('category_id')
                            <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="venue_id" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Lieu / Salle</label>
                        <select id="venue_id" name="venue_id" required class="w-full px-4 py-3 bg-slate-950 border border-slate-800 rounded-xl text-sm text-slate-200 focus:outline-none focus:border-indigo-500 transition shadow-inner">
                            <option value="">Sélectionnez un lieu</option>
                            @foreach ($venues as $v)
                                <option value="{{ $v->id }}" {{ old('venue_id') == $v->id ? 'selected' : '' }}>
                                    {{ $v->name }} ({{ $v->city }})
                                </option>
                            @endforeach
                        </select>
                        @error('venue_id')
                            <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="description" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Description complète</label>
                    <textarea id="description" name="description" rows="5" required placeholder="Présentation du spectacle, programme, artistes, consignes d'accès..."
                        class="w-full px-4 py-3 bg-slate-950 border border-slate-800 rounded-xl text-sm text-white focus:outline-none focus:border-indigo-500 transition shadow-inner">{{ old('description') }}</textarea>
                    @error('description')
                        <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Poster Image Upload with Preview -->
                <div>
                    <label for="image" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Affiche / Visuel officiel</label>
                    <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4">
                        <div id="image-preview-wrapper" class="hidden w-24 h-24 rounded-2xl overflow-hidden border border-slate-700 flex-shrink-0 bg-slate-950">
                            <img id="image-preview" src="#" alt="Aperçu" class="w-full h-full object-cover">
                        </div>
                        <div class="flex-grow w-full">
                            <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" onchange="previewSelectedImage(event)"
                                class="w-full px-4 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-slate-400 file:me-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-600 file:text-white hover:file:bg-indigo-500 cursor-pointer">
                            <p class="text-[11px] text-slate-500 mt-1">Formats acceptés : JPG, PNG, WEBP (Max : 2 Mo). Résolution recommandée : 1200x800px.</p>
                        </div>
                    </div>
                    @error('image')
                        <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Section 2 : Date & Horaires -->
            <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 sm:p-8 space-y-6 shadow-xl">
                <h3 class="text-base sm:text-lg font-bold text-white flex items-center gap-2 border-b border-slate-800 pb-3">
                    <div class="w-8 h-8 rounded-lg bg-indigo-600/20 text-indigo-400 flex items-center justify-center text-sm">
                        <i class="fa-regular fa-clock"></i>
                    </div>
                    <span>Calendrier & Horaires</span>
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
                    <div>
                        <label for="start_time" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Date & Début</label>
                        <input id="start_time" name="start_time" type="datetime-local" required value="{{ old('start_time') }}"
                            class="w-full px-4 py-3 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:outline-none focus:border-indigo-500 transition shadow-inner">
                        @error('start_time')
                            <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="end_time" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Date & Fin</label>
                        <input id="end_time" name="end_time" type="datetime-local" required value="{{ old('end_time') }}"
                            class="w-full px-4 py-3 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:outline-none focus:border-indigo-500 transition shadow-inner">
                        @error('end_time')
                            <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="doors_open_at" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Ouverture des portes</label>
                        <input id="doors_open_at" name="doors_open_at" type="datetime-local" value="{{ old('doors_open_at') }}"
                            class="w-full px-4 py-3 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:outline-none focus:border-indigo-500 transition shadow-inner">
                    </div>
                </div>

                <div>
                    <label for="status" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Statut de mise en ligne</label>
                    <select id="status" name="status" class="w-full sm:w-72 px-4 py-3 bg-slate-950 border border-slate-800 rounded-xl text-xs text-slate-200 focus:outline-none focus:border-indigo-500 transition shadow-inner">
                        <option value="draft" {{ old('status') === 'draft' ? 'selected' : '' }}>Enregistré comme Brouillon</option>
                        <option value="published" {{ old('status') === 'published' ? 'selected' : '' }}>Publié immédiatement (Billetterie ouverte)</option>
                    </select>
                </div>
            </div>

            <!-- Section 3 : Configuration du Plan des Places (Zones & Sièges) -->
            <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 sm:p-8 space-y-6 shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                    <div>
                        <h3 class="text-base sm:text-lg font-bold text-white flex items-center gap-2">
                            <div class="w-8 h-8 rounded-lg bg-indigo-600/20 text-indigo-400 flex items-center justify-center text-sm">
                                <i class="fa-solid fa-couch"></i>
                            </div>
                            <span>Configuration des Zones & Sièges</span>
                        </h3>
                        <p class="text-xs text-slate-400 mt-1">Le système génère automatiquement le maillage vectoriel des sièges pour chaque zone</p>
                    </div>

                    <button type="button" onclick="addSectionRow()" class="px-3.5 py-1.5 rounded-xl bg-indigo-600/20 text-indigo-300 border border-indigo-500/30 hover:bg-indigo-600 hover:text-white text-xs font-semibold transition flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-plus text-[10px]"></i>
                        <span>Ajouter une zone</span>
                    </button>
                </div>

                <div id="sections-container" class="space-y-4">
                    <!-- Default Section 1 -->
                    <div class="section-card p-5 rounded-2xl bg-slate-950 border border-slate-800 space-y-4 relative shadow-sm">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-indigo-400 uppercase tracking-wider">Zone #1</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-5 gap-3">
                            <div class="sm:col-span-2">
                                <label class="block text-[10px] font-semibold text-slate-400 uppercase mb-1">Nom de la Zone</label>
                                <input type="text" name="sections[0][name]" required value="Tribune Honneur (VIP)" placeholder="Ex: Tribune Nord"
                                    class="w-full px-3 py-2 bg-slate-900 border border-slate-800 rounded-lg text-xs text-white focus:border-indigo-500 outline-none">
                            </div>

                            <div>
                                <label class="block text-[10px] font-semibold text-slate-400 uppercase mb-1">Prix unitaire (MAD)</label>
                                <input type="number" step="0.5" min="0" name="sections[0][price]" required value="250"
                                    class="w-full px-3 py-2 bg-slate-900 border border-slate-800 rounded-lg text-xs text-white focus:border-indigo-500 outline-none">
                            </div>

                            <div>
                                <label class="block text-[10px] font-semibold text-slate-400 uppercase mb-1">Rangées (A-Z)</label>
                                <input type="number" min="1" max="15" name="sections[0][rows]" required value="4"
                                    class="w-full px-3 py-2 bg-slate-900 border border-slate-800 rounded-lg text-xs text-white focus:border-indigo-500 outline-none">
                            </div>

                            <div>
                                <label class="block text-[10px] font-semibold text-slate-400 uppercase mb-1">Sièges / Rangée</label>
                                <input type="number" min="1" max="25" name="sections[0][seats_per_row]" required value="10"
                                    class="w-full px-3 py-2 bg-slate-900 border border-slate-800 rounded-lg text-xs text-white focus:border-indigo-500 outline-none">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Submit Action -->
            <div class="flex items-center justify-end gap-4 pt-4">
                <a href="{{ route('organizer.events.index') }}" class="px-6 py-3.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-semibold text-sm transition">
                    Annuler
                </a>
                <button type="submit" class="px-8 py-3.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-sm shadow-xl shadow-indigo-600/30 hover:shadow-indigo-600/50 transition flex items-center gap-2 cursor-pointer glow-hover">
                    <i class="fa-solid fa-check"></i>
                    <span>Enregistrer et générer le plan</span>
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    let sectionCount = 1;

    function addSectionRow() {
        const container = document.getElementById('sections-container');
        const index = sectionCount++;

        const card = document.createElement('div');
        card.className = 'section-card p-5 rounded-2xl bg-slate-950 border border-slate-800 space-y-4 relative animate-slide-in shadow-sm';
        card.innerHTML = `
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-indigo-400 uppercase tracking-wider">Zone #${index + 1}</span>
                <button type="button" onclick="this.closest('.section-card').remove()" class="text-xs text-rose-400 hover:text-rose-300 flex items-center gap-1 cursor-pointer">
                    <i class="fa-solid fa-trash-can text-[10px]"></i> Supprimer
                </button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-5 gap-3">
                <div class="sm:col-span-2">
                    <label class="block text-[10px] font-semibold text-slate-400 uppercase mb-1">Nom de la Zone</label>
                    <input type="text" name="sections[${index}][name]" required placeholder="Ex: Tribune Latérale"
                        class="w-full px-3 py-2 bg-slate-900 border border-slate-800 rounded-lg text-xs text-white focus:border-indigo-500 outline-none">
                </div>
                <div>
                    <label class="block text-[10px] font-semibold text-slate-400 uppercase mb-1">Prix unitaire (MAD)</label>
                    <input type="number" step="0.5" min="0" name="sections[${index}][price]" required value="100"
                        class="w-full px-3 py-2 bg-slate-900 border border-slate-800 rounded-lg text-xs text-white focus:border-indigo-500 outline-none">
                </div>
                <div>
                    <label class="block text-[10px] font-semibold text-slate-400 uppercase mb-1">Rangées (A-Z)</label>
                    <input type="number" min="1" max="15" name="sections[${index}][rows]" required value="3"
                        class="w-full px-3 py-2 bg-slate-900 border border-slate-800 rounded-lg text-xs text-white focus:border-indigo-500 outline-none">
                </div>
                <div>
                    <label class="block text-[10px] font-semibold text-slate-400 uppercase mb-1">Sièges / Rangée</label>
                    <input type="number" min="1" max="25" name="sections[${index}][seats_per_row]" required value="8"
                        class="w-full px-3 py-2 bg-slate-900 border border-slate-800 rounded-lg text-xs text-white focus:border-indigo-500 outline-none">
                </div>
            </div>
        `;
        container.appendChild(card);
    }

    function previewSelectedImage(event) {
        const file = event.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const previewWrapper = document.getElementById('image-preview-wrapper');
                const previewImg = document.getElementById('image-preview');
                previewImg.src = e.target.result;
                previewWrapper.classList.remove('hidden');
            };
            reader.readAsDataURL(file);
        }
    }
</script>
@endpush
@endsection