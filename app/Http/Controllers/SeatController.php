<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Services\ReservationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class SeatController extends Controller
{
    /**
     * Return real-time seating availability map for an event.
     */
    public function getStatus(Event $event, ReservationService $reservationService): JsonResponse
    {
        $status = $reservationService->getSeatsStatusForEvent($event, Auth::id());

        return response()->json($status);
    }
}
