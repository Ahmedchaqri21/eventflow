<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CustomerDashboardController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\OrganizerDashboardController;
use App\Http\Controllers\OrganizerEventController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\ScannerController;
use App\Http\Controllers\SeatController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Routes Publiques & Vitrine
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    $featuredEvents = Schema::hasTable('events')
        ? \App\Models\Event::published()->upcoming()->with(['category', 'venue', 'sections'])->take(3)->get()
        : collect();
    return view('welcome', compact('featuredEvents'));
})->name('home');

Route::get('/events', [EventController::class, 'index'])->name('events.index');
Route::get('/events/{slug}', [EventController::class, 'show'])->name('events.show');

// Consultation du plan des places et polling AJAX de l'état des sièges
Route::get('/events/{event:slug}/seats', [ReservationController::class, 'showSeatingPlan'])->name('events.seats');
Route::get('/events/{event}/seats-status', [SeatController::class, 'getStatus'])->name('events.seats-status');

// Webhook asynchrone des passerelles de paiement (exempt de CSRF, vérifié par HMAC)
Route::post('/webhooks/payment', [PaymentController::class, 'webhook'])->name('webhooks.payment');

/*
|--------------------------------------------------------------------------
| Routes d'Authentification (Invités)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,1');

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);

    Route::get('/forgot-password', [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'store'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update');
});

/*
|--------------------------------------------------------------------------
| Routes Authentifiées (Tous Rôles Actifs)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Réservation et Verrouillage temporaire (Throttle 30 req/min)
    Route::post('/events/{event}/hold-seats', [ReservationController::class, 'hold'])
        ->middleware('throttle:30,1')
        ->name('reservations.hold');

    Route::get('/reservations/{reference}/checkout', [ReservationController::class, 'checkout'])->name('reservations.checkout');
    Route::post('/reservations/{reference}/cancel', [ReservationController::class, 'cancel'])->name('reservations.cancel');

    // Flux de Paiement Sécurisé (Phase 9)
    Route::get('/reservations/{reference}/pay', [PaymentController::class, 'show'])->name('reservations.pay');
    Route::post('/reservations/{reference}/pay', [PaymentController::class, 'process'])
        ->middleware('throttle:20,1')
        ->name('reservations.process-payment');
    Route::get('/reservations/{reference}/confirmation', [PaymentController::class, 'confirmation'])->name('reservations.confirmation');

    // Billets Électroniques (Phase 9)
    Route::get('/tickets/{uuid}', [TicketController::class, 'show'])->name('tickets.show');
    Route::get('/tickets/{uuid}/print', [TicketController::class, 'printable'])->name('tickets.printable');

    // Espace Client
    Route::middleware('role:customer,admin')->prefix('customer')->group(function () {
        Route::get('/orders', [CustomerDashboardController::class, 'orders'])->name('customer.orders');
        Route::get('/tickets', [TicketController::class, 'customerTickets'])->name('customer.tickets');
    });

    // Espace Organisateur
    Route::middleware('role:organizer,admin')->prefix('organizer')->group(function () {
        Route::get('/dashboard', [OrganizerDashboardController::class, 'index'])->name('organizer.dashboard');
        Route::get('/events', [OrganizerEventController::class, 'index'])->name('organizer.events.index');
        Route::get('/events/create', [OrganizerEventController::class, 'create'])->name('organizer.events.create');
        Route::post('/events', [OrganizerEventController::class, 'store'])->name('organizer.events.store');
        Route::get('/events/{event}/edit', [OrganizerEventController::class, 'edit'])->name('organizer.events.edit');
        Route::put('/events/{event}', [OrganizerEventController::class, 'update'])->name('organizer.events.update');
        Route::delete('/events/{event}', [OrganizerEventController::class, 'destroy'])->name('organizer.events.destroy');
        Route::patch('/events/{event}/toggle-status', [OrganizerEventController::class, 'toggleStatus'])->name('organizer.events.toggle-status');

        // Interface de Contrôle à l'Entrée & Scanner QR Code (Phase 9)
        Route::get('/scanner', [ScannerController::class, 'index'])->name('organizer.scanner');
        Route::post('/scanner/verify', [ScannerController::class, 'verify'])
            ->middleware('throttle:120,1')
            ->name('organizer.scanner.verify');

        // Export Données (Phase 10)
        Route::get('/export/reservations', [OrganizerDashboardController::class, 'exportCsv'])->name('organizer.export.reservations');
    });

    // Espace Administrateur
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
        Route::get('/analytics/timeline', [AdminDashboardController::class, 'timeline'])->name('admin.analytics.timeline');
    });
});
