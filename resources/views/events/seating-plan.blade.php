@extends('layouts.app')

@section('title', 'Plan interactif du Stade & Vue 3D — ' . $event->title)

@push('styles')
<style>
    /* Styling interactif des sièges */
    .seat-node {
        transition: transform 0.18s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.18s ease;
    }
    .seat-node:hover:not(:disabled) {
        transform: scale(1.35);
        z-index: 30;
        box-shadow: 0 0 14px rgba(99, 102, 241, 0.85);
    }
    .seat-node.selected {
        transform: scale(1.28);
        box-shadow: 0 0 18px rgba(99, 102, 241, 0.95);
        animation: pulseSeat 2s infinite ease-in-out;
    }
    @keyframes pulseSeat {
        0%, 100% { box-shadow: 0 0 12px rgba(99, 102, 241, 0.8); }
        50% { box-shadow: 0 0 24px rgba(129, 140, 248, 1); }
    }
    /* Texture rayée pour la pelouse de football */
    .pitch-grass {
        background: repeating-linear-gradient(
            0deg,
            #15803d 0px,
            #15803d 28px,
            #16a34a 28px,
            #16a34a 56px
        );
    }
    #plan-zoom-wrapper {
        transition: transform 0.22s ease-out;
        transform-origin: center center;
    }
</style>
@endpush

@section('content')
<div class="py-6 bg-slate-950 min-h-screen text-slate-100 flex flex-col justify-between">
    <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 w-full space-y-5">

        <!-- Top Header & Back Link -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 border-b border-slate-800/80 pb-4">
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
                    <span class="text-indigo-300 font-mono font-semibold">Max. 6 places par commande</span>
                </p>
            </div>

            <!-- Header Controls : 3D Toggle, Zoom & Refresh -->
            <div class="flex items-center gap-2.5">
                <button type="button" onclick="focus3DDrawer()" class="px-3.5 py-2 rounded-xl bg-indigo-600/20 hover:bg-indigo-600/30 text-indigo-300 border border-indigo-500/30 transition text-xs font-bold flex items-center gap-2 shadow-lg cursor-pointer">
                    <i class="fa-solid fa-cube text-indigo-400"></i>
                    <span>Aperçu 3D du Siège</span>
                </button>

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

                <button type="button" onclick="fetchSeatsStatus()" class="p-2.5 rounded-xl bg-slate-900 border border-slate-800 text-slate-400 hover:text-white transition" title="Actualiser la disponibilité">
                    <i id="refresh-icon" class="fa-solid fa-rotate text-xs"></i>
                </button>
            </div>
        </div>

        <!-- Legend Bar -->
        <div class="flex flex-wrap items-center justify-between gap-4 p-3.5 rounded-2xl bg-slate-900/90 border border-slate-800 text-xs backdrop-blur-md shadow-lg">
            <div class="flex flex-wrap items-center gap-5 sm:gap-7">
                <div class="flex items-center gap-2">
                    <span class="w-3.5 h-3.5 rounded-md bg-emerald-500/20 border border-emerald-500/60 flex items-center justify-center text-[9px] text-emerald-300"></span>
                    <span class="text-slate-300 font-medium">Disponible</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="w-3.5 h-3.5 rounded-md bg-indigo-600 border border-indigo-400 shadow-sm shadow-indigo-600/50"></span>
                    <span class="text-slate-300 font-medium">Sélectionné (<span id="legend-selected-count">0</span>/6)</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="w-3.5 h-3.5 rounded-md bg-amber-500/20 border border-amber-500/50 flex items-center justify-center text-[9px] text-amber-300">
                        <i class="fa-solid fa-lock text-[7px]"></i>
                    </span>
                    <span class="text-slate-300 font-medium">En cours de réservation (10 min)</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="w-3.5 h-3.5 rounded-md bg-slate-800 border border-slate-700 opacity-60 flex items-center justify-center text-slate-500">
                        <i class="fa-solid fa-xmark text-[7px]"></i>
                    </span>
                    <span class="text-slate-400 font-medium">Réservé / Vendu</span>
                </div>
            </div>

            <div class="text-[11px] text-slate-400 hidden sm:flex items-center gap-1.5">
                <i class="fa-solid fa-eye text-indigo-400"></i>
                <span>Survolez n'importe quel siège pour voir le point de vue 3D du terrain</span>
            </div>
        </div>

        <!-- Error Banner -->
        <div id="selection-error" class="hidden p-4 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs flex items-center justify-between shadow-xl">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-circle-exclamation text-rose-400 text-base"></i>
                <span id="selection-error-text" class="font-medium">Message d'erreur</span>
            </div>
            <button type="button" onclick="this.parentElement.classList.add('hidden')" class="text-rose-400 hover:text-white p-1">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- Main Workspace : 2D Top-Down Stadium & 3D POV Split Layout -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- Left / Main Area : Interactive 2D Top-Down Stadium Map -->
            <div class="lg:col-span-8 bg-slate-900/60 border border-slate-800 rounded-3xl p-4 sm:p-6 shadow-2xl relative overflow-hidden">
                <div id="plan-loading" class="absolute inset-0 bg-slate-950/80 backdrop-blur-sm z-30 flex items-center justify-center">
                    <div class="text-center space-y-2">
                        <i class="fa-solid fa-circle-notch fa-spin text-3xl text-indigo-500"></i>
                        <p class="text-xs font-semibold text-slate-300">Synchronisation des sièges avec la base MySQL...</p>
                    </div>
                </div>

                <!-- Stadium Zoom Container -->
                <div class="overflow-x-auto min-h-[500px] flex items-center justify-center py-2">
                    <div id="plan-zoom-wrapper" class="w-full flex flex-col items-center justify-center gap-6">

                        <!-- Top Stand : Tribune Nord (Derrière le but Nord) -->
                        <div class="w-full max-w-xl text-center space-y-1.5">
                            <div class="text-[10px] uppercase font-bold tracking-widest text-indigo-400 flex items-center justify-center gap-2">
                                <i class="fa-solid fa-angles-down text-[8px]"></i>
                                <span>Tribune Nord • Derrière les Buts</span>
                                <i class="fa-solid fa-angles-down text-[8px]"></i>
                            </div>
                            <div id="stand-north" class="w-full flex flex-col items-center space-y-2"></div>
                        </div>

                        <!-- Center Stadium Arena : West Stand + Football Pitch + East Stand -->
                        <div class="flex items-center justify-center gap-4 sm:gap-6 w-full">

                            <!-- West Stand (Tribune Ouest / VIP / Bancs de Touche) -->
                            <div class="flex flex-col items-center space-y-2 min-w-[120px] sm:min-w-[160px]">
                                <div class="text-[10px] uppercase font-bold tracking-widest text-amber-400 flex items-center gap-1.5 mb-1">
                                    <i class="fa-solid fa-crown text-[8px]"></i>
                                    <span>Tribune Ouest VIP</span>
                                </div>
                                <div id="stand-west" class="flex flex-col items-center space-y-2 w-full"></div>
                            </div>

                            <!-- 2D Football Pitch Graphic -->
                            <div class="pitch-grass w-56 sm:w-72 h-80 sm:h-96 rounded-xl border-2 border-white/80 shadow-2xl relative flex flex-col justify-between p-2.5 select-none overflow-hidden shrink-0">
                                <!-- Goal North -->
                                <div class="w-28 sm:w-36 h-12 border-b-2 border-x-2 border-white/80 mx-auto rounded-b flex items-center justify-center">
                                    <span class="text-[8px] uppercase tracking-wider text-white/70 font-bold">But Nord</span>
                                </div>

                                <!-- Center Circle & Line -->
                                <div class="relative w-full flex items-center justify-center">
                                    <div class="w-full h-0.5 bg-white/80 absolute"></div>
                                    <div class="w-16 sm:w-20 h-16 sm:h-20 rounded-full border-2 border-white/80 flex items-center justify-center z-10">
                                        <div class="w-2 h-2 rounded-full bg-white"></div>
                                    </div>
                                </div>

                                <!-- Goal South -->
                                <div class="w-28 sm:w-36 h-12 border-t-2 border-x-2 border-white/80 mx-auto rounded-t flex items-center justify-center">
                                    <span class="text-[8px] uppercase tracking-wider text-white/70 font-bold">But Sud</span>
                                </div>
                            </div>

                            <!-- East Stand (Tribune Est / Présidentielle) -->
                            <div class="flex flex-col items-center space-y-2 min-w-[120px] sm:min-w-[160px]">
                                <div class="text-[10px] uppercase font-bold tracking-widest text-indigo-400 flex items-center gap-1.5 mb-1">
                                    <i class="fa-solid fa-star text-[8px]"></i>
                                    <span>Tribune Est</span>
                                </div>
                                <div id="stand-east" class="flex flex-col items-center space-y-2 w-full"></div>
                            </div>
                        </div>

                        <!-- Bottom Stand : Tribune Sud (Derrière le but Sud) -->
                        <div class="w-full max-w-xl text-center space-y-1.5">
                            <div id="stand-south" class="w-full flex flex-col items-center space-y-2"></div>
                            <div class="text-[10px] uppercase font-bold tracking-widest text-indigo-400 flex items-center justify-center gap-2">
                                <i class="fa-solid fa-angles-up text-[8px]"></i>
                                <span>Tribune Sud • Supporters</span>
                                <i class="fa-solid fa-angles-up text-[8px]"></i>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

            <!-- Right Area : 3D Point-of-View Preview Drawer -->
            <div id="drawer-3d" class="lg:col-span-4 bg-slate-900 border border-slate-800 rounded-3xl p-5 shadow-2xl space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                        <h3 class="text-sm font-bold text-white uppercase tracking-wider font-display">Point de Vue 3D du Siège</h3>
                    </div>
                    <button type="button" onclick="reset3DCamera()" class="text-[11px] text-indigo-400 hover:text-indigo-300 font-semibold transition cursor-pointer" title="Recentrer vers le terrain">
                        <i class="fa-solid fa-arrows-rotate me-1"></i>Recentrer
                    </button>
                </div>

                <!-- Three.js Canvas Viewport -->
                <div id="stadium-3d-viewport" class="w-full h-64 sm:h-72 bg-slate-950 rounded-2xl overflow-hidden border border-slate-800 relative shadow-inner">
                    <!-- Overlay Seat Info -->
                    <div class="absolute top-2.5 left-2.5 z-20 bg-slate-900/90 backdrop-blur-md px-3 py-1.5 rounded-xl border border-slate-700 text-[11px]">
                        <span class="text-slate-400">Siège ciblé : </span>
                        <span id="preview-seat-label" class="font-bold text-indigo-300">Sélectionnez un siège</span>
                    </div>

                    <!-- Look around hint badge -->
                    <div class="absolute bottom-2.5 right-2.5 z-20 bg-slate-950/80 backdrop-blur-sm px-2.5 py-1 rounded-lg text-[10px] text-slate-400 border border-slate-800 pointer-events-none">
                        <i class="fa-solid fa-arrows-up-down-left-right text-indigo-400 me-1"></i>Pivotez la vue à 360°
                    </div>
                </div>

                <!-- Seat Specs Card -->
                <div class="p-3.5 rounded-2xl bg-slate-950/60 border border-slate-800/80 space-y-2 text-xs">
                    <div class="flex justify-between items-center text-slate-400">
                        <span>Catégorie / Zone :</span>
                        <span id="preview-section-name" class="font-semibold text-white">—</span>
                    </div>
                    <div class="flex justify-between items-center text-slate-400">
                        <span>Distance estimée au terrain :</span>
                        <span id="preview-distance" class="font-mono text-emerald-400 font-bold">—</span>
                    </div>
                    <div class="flex justify-between items-center text-slate-400">
                        <span>Tarif unitaire :</span>
                        <span id="preview-price" class="font-bold text-indigo-400 text-sm font-display">— MAD</span>
                    </div>
                </div>

                <!-- Quality Note -->
                <div class="p-3 rounded-xl bg-indigo-500/10 border border-indigo-500/20 text-[11px] text-indigo-300 flex items-center gap-2">
                    <i class="fa-solid fa-circle-info text-indigo-400"></i>
                    <span>La simulation 3D calcule la hauteur et l'angle réel des yeux d'un spectateur depuis ce siège.</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Floating Dock : Order Summary & 10-Minute Hold Action -->
    <div id="reservation-dock" class="sticky bottom-0 z-40 bg-slate-900/95 backdrop-blur-md border-t border-slate-800 py-4 px-4 sm:px-8 mt-10 shadow-2xl">
        <div class="max-w-[1440px] mx-auto flex flex-col md:flex-row items-center justify-between gap-4">
            
            <!-- Selected Seats Summary -->
            <div class="flex flex-col sm:flex-row items-center gap-4 w-full md:w-auto">
                <div class="text-center sm:text-left">
                    <div class="flex items-center gap-2 justify-center sm:justify-start">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Places sélectionnées :</span>
                        <span id="dock-seats-count" class="px-2.5 py-0.5 rounded-full text-xs font-black bg-indigo-600 text-white shadow-sm font-display">0 / 6</span>
                    </div>
                    <div id="selected-chips" class="flex flex-wrap items-center justify-center sm:justify-start gap-2 mt-2 max-w-2xl">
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
@endsection

@push('scripts')
<!-- Three.js r128 & OrbitControls via CDN -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/three@0.128.0/examples/js/controls/OrbitControls.js"></script>

<script>
    /**
     * Moteur 3D Three.js pour la simulation du Point de Vue Siège
     */
    class EventFlowStadium3D {
        constructor(canvasContainerId) {
            this.container = document.getElementById(canvasContainerId);
            if (!this.container) return;

            this.scene = null;
            this.camera = null;
            this.renderer = null;
            this.controls = null;
            this.animationFrameId = null;
            this.isDisposed = false;
            this.currentSeatPOV = { x: 0, y: 16, z: 62, lookAt: { x: 0, y: 1, z: 0 } };

            this.init();
        }

        init() {
            if (!window.WebGLRenderingContext) {
                this.showFallback("WebGL non supporté par ce navigateur.");
                return;
            }

            const width = this.container.clientWidth || 320;
            const height = this.container.clientHeight || 260;

            // Scène
            this.scene = new THREE.Scene();
            this.scene.background = new THREE.Color(0x020617);
            this.scene.fog = new THREE.FogExp2(0x020617, 0.007);

            // Caméra
            this.camera = new THREE.PerspectiveCamera(62, width / height, 0.5, 300);
            this.camera.position.set(0, 16, 62);

            // Renderer
            this.renderer = new THREE.WebGLRenderer({ antialias: true, powerPreference: 'high-performance' });
            this.renderer.setSize(width, height);
            this.renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
            this.renderer.shadowMap.enabled = true;
            this.container.appendChild(this.renderer.domElement);

            // OrbitControls
            if (typeof THREE.OrbitControls !== 'undefined') {
                this.controls = new THREE.OrbitControls(this.camera, this.renderer.domElement);
                this.controls.enableDamping = true;
                this.controls.dampingFactor = 0.06;
                this.controls.maxDistance = 150;
                this.controls.minDistance = 4;
                this.controls.maxPolarAngle = Math.PI / 2 + 0.02;
            }

            // Construction du stade
            this.buildLighting();
            this.buildPitch();
            this.buildGoals();
            this.buildStadiumTiers();

            // Resize
            this.resizeObserver = new ResizeObserver(() => this.onResize());
            this.resizeObserver.observe(this.container);

            // Animation Loop
            this.animate();
        }

        buildLighting() {
            const ambient = new THREE.AmbientLight(0x64748b, 1.4);
            this.scene.add(ambient);

            const centerLight = new THREE.DirectionalLight(0xffffff, 1.2);
            centerLight.position.set(0, 45, 0);
            this.scene.add(centerLight);

            // 4 mâts d'éclairage de stade
            const mastCoords = [[-60, 36, -45], [60, 36, -45], [-60, 36, 45], [60, 36, 45]];
            mastCoords.forEach(pos => {
                const spot = new THREE.SpotLight(0xe0e7ff, 2.8);
                spot.position.set(pos[0], pos[1], pos[2]);
                spot.target.position.set(0, 0, 0);
                spot.angle = Math.PI / 4.2;
                spot.penumbra = 0.5;
                this.scene.add(spot);
                this.scene.add(spot.target);

                const mastGeom = new THREE.CylinderGeometry(0.5, 1.0, pos[1], 8);
                const mastMat = new THREE.MeshStandardMaterial({ color: 0x1e293b, metalness: 0.8 });
                const mast = new THREE.Mesh(mastGeom, mastMat);
                mast.position.set(pos[0], pos[1] / 2, pos[2]);
                this.scene.add(mast);
            });
        }

        buildPitch() {
            // Création de la texture rayée de pelouse
            const canvas = document.createElement('canvas');
            canvas.width = 512;
            canvas.height = 512;
            const ctx = canvas.getContext('2d');

            ctx.fillStyle = '#15803d';
            ctx.fillRect(0, 0, 512, 512);
            ctx.fillStyle = '#16a34a';
            for (let i = 0; i < 512; i += 64) {
                ctx.fillRect(0, i, 512, 32);
            }

            // Lignes blanches de football
            ctx.strokeStyle = '#ffffff';
            ctx.lineWidth = 4;
            ctx.strokeRect(32, 32, 448, 448);
            ctx.beginPath();
            ctx.moveTo(32, 256);
            ctx.lineTo(480, 256);
            ctx.stroke();

            ctx.beginPath();
            ctx.arc(256, 256, 46, 0, Math.PI * 2);
            ctx.stroke();

            ctx.strokeRect(176, 32, 160, 60);
            ctx.strokeRect(176, 420, 160, 60);

            const pitchTexture = new THREE.CanvasTexture(canvas);
            const pitchGeom = new THREE.PlaneGeometry(68, 105);
            const pitchMat = new THREE.MeshStandardMaterial({ map: pitchTexture, roughness: 0.85 });
            const pitch = new THREE.Mesh(pitchGeom, pitchMat);
            pitch.rotation.x = -Math.PI / 2;
            this.scene.add(pitch);

            // Contour asphalte
            const apronGeom = new THREE.PlaneGeometry(82, 118);
            const apronMat = new THREE.MeshStandardMaterial({ color: 0x0f172a, roughness: 0.9 });
            const apron = new THREE.Mesh(apronGeom, apronMat);
            apron.rotation.x = -Math.PI / 2;
            apron.position.y = -0.04;
            this.scene.add(apron);
        }

        buildGoals() {
            const goalMat = new THREE.MeshStandardMaterial({ color: 0xffffff, metalness: 0.8 });
            [-52.5, 52.5].forEach(z => {
                const goalGroup = new THREE.Group();
                const postL = new THREE.Mesh(new THREE.CylinderGeometry(0.12, 0.12, 2.44, 8), goalMat);
                postL.position.set(-3.66, 1.22, 0);
                const postR = new THREE.Mesh(new THREE.CylinderGeometry(0.12, 0.12, 2.44, 8), goalMat);
                postR.position.set(3.66, 1.22, 0);

                const crossbar = new THREE.Mesh(new THREE.CylinderGeometry(0.12, 0.12, 7.32, 8), goalMat);
                crossbar.rotation.z = Math.PI / 2;
                crossbar.position.set(0, 2.44, 0);

                goalGroup.add(postL, postR, crossbar);
                goalGroup.position.set(0, 0, z);
                this.scene.add(goalGroup);
            });
        }

        buildStadiumTiers() {
            const standMat = new THREE.MeshStandardMaterial({ color: 0x1e293b, roughness: 0.7 });

            // Tribunes latérales (Est et Ouest)
            [-1, 1].forEach(side => {
                const stand = new THREE.Mesh(new THREE.BoxGeometry(22, 12, 110), standMat);
                stand.position.set(side * 50, 5, 0);
                stand.rotation.z = -side * 0.28;
                this.scene.add(stand);
            });

            // Tribunes derrières les buts (Nord et Sud)
            [-1, 1].forEach(side => {
                const stand = new THREE.Mesh(new THREE.BoxGeometry(80, 12, 22), standMat);
                stand.position.set(0, 5, side * 68);
                stand.rotation.x = side * 0.28;
                this.scene.add(stand);
            });
        }

        setSeatPOV(sectionName, rowLabel, seatNumber, totalSeatsInRow = 15) {
            if (!this.camera) return;

            const nameLower = (sectionName || '').toLowerCase();
            const rIndex = parseInt(rowLabel, 10) || (rowLabel ? rowLabel.charCodeAt(0) - 64 : 1);
            const sIndex = parseInt(seatNumber, 10) || 1;

            const elevation = 3.5 + (rIndex * 1.35);
            const depth = 38.0 + (rIndex * 1.8);
            const spread = (sIndex - (totalSeatsInRow / 2)) * 1.6;

            let posX = 0, posY = elevation, posZ = depth;
            let targetX = 0, targetY = 1.0, targetZ = 0;

            if (nameLower.includes('nord') || nameLower.includes('north')) {
                posX = spread;
                posZ = -(54 + (rIndex * 1.8));
                targetZ = 20;
            } else if (nameLower.includes('sud') || nameLower.includes('south')) {
                posX = spread;
                posZ = 54 + (rIndex * 1.8);
                targetZ = -20;
            } else if (nameLower.includes('est') || nameLower.includes('east') || nameLower.includes('président') || nameLower.includes('president')) {
                posX = depth;
                posZ = spread;
                targetX = -12;
            } else {
                // Ouest / VIP / Défaut
                posX = -depth;
                posZ = spread;
                targetX = 12;
            }

            this.currentSeatPOV = { x: posX, y: posY, z: posZ, lookAt: { x: targetX, y: targetY, z: targetZ } };
            this.transitionCameraTo(posX, posY, posZ, targetX, targetY, targetZ);
        }

        transitionCameraTo(targetX, targetY, targetZ, lookX, lookY, lookZ) {
            const startPos = this.camera.position.clone();
            const endPos = new THREE.Vector3(targetX, targetY, targetZ);
            const startTime = performance.now();
            const duration = 600;

            const animateStep = (now) => {
                const elapsed = now - startTime;
                const progress = Math.min(elapsed / duration, 1.0);
                const ease = 1 - Math.pow(1 - progress, 3);

                this.camera.position.lerpVectors(startPos, endPos, ease);
                this.camera.lookAt(lookX, lookY, lookZ);

                if (this.controls) {
                    this.controls.target.set(lookX, lookY, lookZ);
                }

                if (progress < 1.0 && !this.isDisposed) {
                    requestAnimationFrame(animateStep);
                }
            };
            requestAnimationFrame(animateStep);
        }

        resetPOV() {
            if (!this.currentSeatPOV) return;
            this.transitionCameraTo(
                this.currentSeatPOV.x,
                this.currentSeatPOV.y,
                this.currentSeatPOV.z,
                this.currentSeatPOV.lookAt.x,
                this.currentSeatPOV.lookAt.y,
                this.currentSeatPOV.lookAt.z
            );
        }

        animate() {
            if (this.isDisposed) return;
            this.animationFrameId = requestAnimationFrame(() => this.animate());

            if (this.controls) {
                this.controls.update();
            }

            if (this.renderer && this.scene && this.camera) {
                this.renderer.render(this.scene, this.camera);
            }
        }

        onResize() {
            if (!this.container || !this.renderer || !this.camera) return;
            const width = this.container.clientWidth;
            const height = this.container.clientHeight;
            if (width === 0 || height === 0) return;

            this.camera.aspect = width / height;
            this.camera.updateProjectionMatrix();
            this.renderer.setSize(width, height);
        }

        showFallback(msg) {
            this.container.innerHTML = `
                <div class="h-full w-full flex flex-col items-center justify-center p-6 text-center text-slate-400 bg-slate-900 rounded-2xl">
                    <i class="fa-solid fa-cube text-3xl text-indigo-400 mb-2"></i>
                    <p class="text-xs font-semibold">${msg}</p>
                </div>
            `;
        }

        destroy() {
            this.isDisposed = true;
            if (this.animationFrameId) cancelAnimationFrame(this.animationFrameId);
            if (this.resizeObserver) this.resizeObserver.disconnect();

            if (this.scene) {
                this.scene.traverse((obj) => {
                    if (obj.isMesh) {
                        if (obj.geometry) obj.geometry.dispose();
                        if (obj.material) {
                            if (Array.isArray(obj.material)) obj.material.forEach(m => m.dispose());
                            else obj.material.dispose();
                        }
                    }
                });
            }

            if (this.renderer) {
                this.renderer.dispose();
                if (this.renderer.domElement && this.renderer.domElement.parentNode) {
                    this.renderer.domElement.parentNode.removeChild(this.renderer.domElement.parentNode);
                }
            }
        }
    }

    // Variables globales
    const eventId = {{ $event->id }};
    const statusApiUrl = "{{ route('events.seats-status', $event->id) }}";
    const holdApiUrl = "{{ route('reservations.hold', $event->id) }}";

    let sectionsData = [];
    let selectedSeats = new Map();
    let currentZoom = 1;
    let stadium3D = null;

    // Zoom Helpers
    function zoomIn() {
        if (currentZoom < 1.45) {
            currentZoom += 0.15;
            applyZoom();
        }
    }
    function zoomOut() {
        if (currentZoom > 0.75) {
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
        if (wrapper) wrapper.style.transform = `scale(${currentZoom})`;
    }

    function reset3DCamera() {
        if (stadium3D) stadium3D.resetPOV();
    }

    function focus3DDrawer() {
        const drawer = document.getElementById('drawer-3d');
        if (drawer) drawer.scrollIntoView({ behavior: 'smooth' });
    }

    // Initialisation
    document.addEventListener('DOMContentLoaded', () => {
        stadium3D = new EventFlowStadium3D('stadium-3d-viewport');
        fetchSeatsStatus();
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
            renderStadiumSections(sectionsData);

            if (sectionsData.length > 0 && sectionsData[0].seats.length > 0) {
                const s = sectionsData[0].seats[0];
                update3DPreview(sectionsData[0].name, s.row, s.number, sectionsData[0].price);
            }
        } catch (err) {
            console.error('Erreur chargement places:', err);
        } finally {
            document.getElementById('plan-loading').classList.add('hidden');
            if (refreshIcon) refreshIcon.classList.remove('fa-spin');
        }
    }

    function renderStadiumSections(sections) {
        const containers = {
            north: document.getElementById('stand-north'),
            south: document.getElementById('stand-south'),
            east: document.getElementById('stand-east'),
            west: document.getElementById('stand-west')
        };

        Object.values(containers).forEach(c => { if(c) c.innerHTML = ''; });

        sections.forEach((sec, idx) => {
            const nameLower = sec.name.toLowerCase();
            let targetContainer = containers.west;

            if (nameLower.includes('nord') || nameLower.includes('north')) {
                targetContainer = containers.north;
            } else if (nameLower.includes('sud') || nameLower.includes('south')) {
                targetContainer = containers.south;
            } else if (nameLower.includes('est') || nameLower.includes('east') || nameLower.includes('président') || nameLower.includes('president')) {
                targetContainer = containers.east;
            } else if (nameLower.includes('ouest') || nameLower.includes('west') || nameLower.includes('vip')) {
                targetContainer = containers.west;
            } else {
                const keys = ['west', 'east', 'north', 'south'];
                targetContainer = containers[keys[idx % 4]];
            }

            const sectionEl = document.createElement('div');
            sectionEl.className = 'w-full p-2.5 rounded-2xl bg-slate-900/80 border border-slate-800 space-y-2';

            sectionEl.innerHTML = `
                <div class="flex items-center justify-between pb-1.5 border-b border-slate-800 text-[11px]">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full" style="background-color: ${sec.color}"></span>
                        <span class="font-bold text-white uppercase">${sec.name}</span>
                    </div>
                    <span class="font-extrabold text-indigo-400 font-display">${sec.price.toFixed(2)} MAD</span>
                </div>
            `;

            const rowsMap = new Map();
            sec.seats.forEach(s => {
                if (!rowsMap.has(s.row)) rowsMap.set(s.row, []);
                rowsMap.get(s.row).push(s);
            });

            const rowsContainer = document.createElement('div');
            rowsContainer.className = 'flex flex-col items-center gap-1.5';

            rowsMap.forEach((seatsInRow, rowLabel) => {
                const rowDiv = document.createElement('div');
                rowDiv.className = 'flex items-center gap-1.5';

                const rowLabelSpan = document.createElement('span');
                rowLabelSpan.className = 'w-5 text-[10px] font-mono font-bold text-slate-500 text-center select-none';
                rowLabelSpan.innerText = rowLabel;
                rowDiv.appendChild(rowLabelSpan);

                seatsInRow.forEach(seat => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.dataset.seatId = seat.id;
                    const isSelected = selectedSeats.has(seat.id);

                    let classes = 'seat-node w-6 h-6 sm:w-7 sm:h-7 rounded-md flex items-center justify-center text-[10px] font-bold select-none cursor-pointer ';

                    if (isSelected) {
                        classes += 'bg-indigo-600 text-white border border-indigo-300 selected';
                        btn.innerHTML = seat.number;
                        btn.onclick = () => toggleSeat(seat, sec.name, sec.price);
                    } else if (seat.status === 'booked' || seat.status === 'blocked') {
                        classes += 'bg-slate-800/80 text-slate-600 border border-slate-700/60 cursor-not-allowed opacity-40';
                        btn.disabled = true;
                        btn.innerHTML = '<i class="fa-solid fa-xmark text-[7px]"></i>';
                        btn.title = `Rang ${seat.row} - N°${seat.number} (Déjà réservé)`;
                    } else if (seat.status === 'locked') {
                        classes += 'bg-amber-500/20 text-amber-400 border border-amber-500/40 cursor-not-allowed';
                        btn.disabled = true;
                        btn.innerHTML = '<i class="fa-solid fa-lock text-[7px]"></i>';
                        btn.title = `Rang ${seat.row} - N°${seat.number} (Verrouillé par un autre acheteur)`;
                    } else {
                        classes += 'bg-emerald-500/20 hover:bg-emerald-500/40 text-emerald-300 border border-emerald-500/40';
                        btn.innerHTML = seat.number;
                        btn.title = `Rang ${seat.row} - N°${seat.number} (${sec.name} : ${sec.price.toFixed(2)} MAD)`;
                        btn.onclick = () => toggleSeat(seat, sec.name, sec.price);
                    }

                    btn.onmouseenter = () => update3DPreview(sec.name, seat.row, seat.number, sec.price);

                    btn.className = classes;
                    rowDiv.appendChild(btn);
                });

                rowsContainer.appendChild(rowDiv);
            });

            sectionEl.appendChild(rowsContainer);
            if (targetContainer) targetContainer.appendChild(sectionEl);
        });

        updateDock();
    }

    function update3DPreview(sectionName, row, number, price) {
        document.getElementById('preview-seat-label').innerText = `${sectionName} • Rang ${row} - N°${number}`;
        document.getElementById('preview-section-name').innerText = sectionName;
        document.getElementById('preview-price').innerText = `${price.toFixed(2)} MAD`;

        const rIndex = parseInt(row, 10) || 1;
        const distEst = 16 + (rIndex * 1.8);
        document.getElementById('preview-distance').innerText = `~ ${distEst.toFixed(0)} mètres`;

        if (stadium3D) {
            stadium3D.setSeatPOV(sectionName, row, number);
        }
    }

    function toggleSeat(seat, sectionName, price) {
        hideError();

        if (selectedSeats.has(seat.id)) {
            selectedSeats.delete(seat.id);
        } else {
            if (selectedSeats.size >= 6) {
                showError("Limite de sécurité : vous ne pouvez pas réserver plus de 6 places par commande.");
                return;
            }
            selectedSeats.set(seat.id, {
                id: seat.id,
                row: seat.row,
                number: seat.number,
                sectionName: sectionName,
                price: price
            });
            update3DPreview(sectionName, seat.row, seat.number, price);
        }

        renderStadiumSections(sectionsData);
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
                    <span>${s.sectionName} R${s.row}-N°${s.number} (${s.price.toFixed(2)} MAD)</span>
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
        renderStadiumSections(sectionsData);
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
        btnText.innerText = "Verrouillage des places...";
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
                window.location.href = result.redirect_url;
            } else {
                showError(result.message || "Certaines places sélectionnées ne sont plus disponibles.");
                if (result.unavailable_seat_ids) {
                    result.unavailable_seat_ids.forEach(id => selectedSeats.delete(id));
                }
                fetchSeatsStatus();
            }
        } catch (err) {
            console.error('Erreur réservation:', err);
            showError("Erreur de connexion. Veuillez vérifier votre réseau.");
        } finally {
            btn.disabled = (selectedSeats.size === 0);
            btnText.innerText = "Bloquer mes places (10 min)";
            btnIcon.className = "fa-solid fa-arrow-right text-xs";
        }
    }
</script>
@endpush
