@extends('layouts.app')

@section('title', 'Modifier ' . $event->title . ' — Espace Organisateur')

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
                <h1 class="text-2xl sm:text-3xl font-extrabold text-white font-display mt-0.5">Modifier l'Événement</h1>
                <p class="text-xs text-slate-400">Mettez à jour les informations, la programmation ou l'affiche</p>
            </div>
            <a href="{{ route('events.show', $event->slug) }}" target="_blank" class="px-4 py-2 rounded-xl bg-slate-900 border border-slate-800 text-slate-300 text-xs font-semibold hover:text-white transition flex items-center gap-2 self-start sm:self-auto">
                <i class="fa-solid fa-arrow-up-right-from-square text-[10px] text-indigo-400"></i>
                <span>Voir la fiche publique</span>
            </a>
        </div>

        <form action="{{ route('organizer.events.update', $event->id) }}" method="POST" enctype="multipart/form-data" class="space-y-8">
            @csrf
            @method('PUT')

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
                    <input id="title" name="title" type="text" required value="{{ old('title', $event->title) }}"
                        class="w-full px-4 py-3 bg-slate-950 border @error('title') border-rose-500 @else border-slate-800 @enderror rounded-xl text-sm text-white focus:outline-none focus:border-indigo-500 transition shadow-inner">
                    @error('title')
                        <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div>
                        <label for="category_id" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Catégorie</label>
                        <select id="category_id" name="category_id" required class="w-full px-4 py-3 bg-slate-950 border border-slate-800 rounded-xl text-sm text-slate-200 focus:outline-none focus:border-indigo-500 transition shadow-inner">
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id', $event->category_id) == $cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="venue_id" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Lieu / Salle</label>
                        <select id="venue_id" name="venue_id" required class="w-full px-4 py-3 bg-slate-950 border border-slate-800 rounded-xl text-sm text-slate-200 focus:outline-none focus:border-indigo-500 transition shadow-inner">
                            @foreach ($venues as $v)
                                <option value="{{ $v->id }}" {{ old('venue_id', $event->venue_id) == $v->id ? 'selected' : '' }}>
                                    {{ $v->name }} ({{ $v->city }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="description" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Description</label>
                    <textarea id="description" name="description" rows="5" required
                        class="w-full px-4 py-3 bg-slate-950 border border-slate-800 rounded-xl text-sm text-white focus:outline-none focus:border-indigo-500 transition shadow-inner">{{ old('description', $event->description) }}</textarea>
                </div>

                <!-- Poster Image Upload -->
                <div>
                    <label for="image" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Remplacer l'affiche (Optionnel)</label>
                    <div class="flex items-center gap-4 mb-3">
                        <img id="current-poster-preview" src="{{ $event->image_url }}" alt="{{ $event->title }}" class="w-20 h-20 rounded-xl object-cover border border-slate-800 flex-shrink-0">
                        <div class="text-xs text-slate-400">
                            <p class="text-white font-medium">Affiche actuelle</p>
                            <p class="text-slate-500">Sélectionnez un nouveau fichier si vous souhaitez la remplacer.</p>
                        </div>
                    </div>
                    <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" onchange="previewPosterChange(event)"
                        class="w-full px-4 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-slate-400 file:me-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-600 file:text-white cursor-pointer">
                    @error('image')
                        <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Section 2 : Date & Statut -->
            <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 sm:p-8 space-y-6 shadow-xl">
                <h3 class="text-base sm:text-lg font-bold text-white flex items-center gap-2 border-b border-slate-800 pb-3">
                    <div class="w-8 h-8 rounded-lg bg-indigo-600/20 text-indigo-400 flex items-center justify-center text-sm">
                        <i class="fa-regular fa-clock"></i>
                    </div>
                    <span>Horaires & Statut</span>
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
                    <div>
                        <label for="start_time" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Début</label>
                        <input id="start_time" name="start_time" type="datetime-local" required
                            value="{{ old('start_time', $event->start_time->format('Y-m-d\TH:i')) }}"
                            class="w-full px-4 py-3 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:outline-none focus:border-indigo-500 transition shadow-inner">
                    </div>

                    <div>
                        <label for="end_time" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Fin</label>
                        <input id="end_time" name="end_time" type="datetime-local" required
                            value="{{ old('end_time', $event->end_time->format('Y-m-d\TH:i')) }}"
                            class="w-full px-4 py-3 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:outline-none focus:border-indigo-500 transition shadow-inner">
                    </div>

                    <div>
                        <label for="doors_open_at" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Portes</label>
                        <input id="doors_open_at" name="doors_open_at" type="datetime-local"
                            value="{{ old('doors_open_at', $event->doors_open_at ? $event->doors_open_at->format('Y-m-d\TH:i') : '') }}"
                            class="w-full px-4 py-3 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:outline-none focus:border-indigo-500 transition shadow-inner">
                    </div>
                </div>

                <div>
                    <label for="status" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Statut</label>
                    <select id="status" name="status" class="w-full sm:w-72 px-4 py-3 bg-slate-950 border border-slate-800 rounded-xl text-xs text-slate-200 focus:outline-none focus:border-indigo-500 transition shadow-inner">
                        <option value="draft" {{ old('status', $event->status) === 'draft' ? 'selected' : '' }}>Brouillon</option>
                        <option value="published" {{ old('status', $event->status) === 'published' ? 'selected' : '' }}>Publié (En vente)</option>
                        <option value="completed" {{ old('status', $event->status) === 'completed' ? 'selected' : '' }}>Terminé</option>
                        <option value="cancelled" {{ old('status', $event->status) === 'cancelled' ? 'selected' : '' }}>Annulé</option>
                    </select>
                </div>
            </div>

            <!-- Submit Action -->
            <div class="flex items-center justify-end gap-4 pt-4">
                <a href="{{ route('organizer.events.index') }}" class="px-6 py-3.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-semibold text-sm transition">
                    Annuler
                </a>
                <button type="submit" class="px-8 py-3.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-sm shadow-xl shadow-indigo-600/30 hover:shadow-indigo-600/50 transition flex items-center gap-2 cursor-pointer glow-hover">
                    <i class="fa-solid fa-check"></i>
                    <span>Enregistrer les modifications</span>
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function previewPosterChange(event) {
        const file = event.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const previewImg = document.getElementById('current-poster-preview');
                previewImg.src = e.target.result;
            };
            reader.readAsDataURL(file);
        }
    }
</script>
@endpush
@endsection