<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Reservation;
use App\Models\Ticket;
use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class TicketService
{
    /**
     * Issue electronic tickets for a confirmed reservation.
     *
     * @param Reservation $reservation
     * @return Collection<int, Ticket>
     */
    public function issueTicketsForReservation(Reservation $reservation): Collection
    {
        $reservation->loadMissing(['items.seat', 'event']);

        $tickets = collect();

        foreach ($reservation->items as $item) {
            $existing = Ticket::where('reservation_id', $reservation->id)
                ->where('seat_id', $item->seat_id)
                ->first();

            if ($existing) {
                $tickets->push($existing);
                continue;
            }

            $uuid = (string) Str::uuid();
            $ticketNumber = 'TKT-' . date('Y') . '-' . strtoupper(Str::random(4)) . '-' . strtoupper(Str::random(4));
            $signature = Ticket::computeSignature($uuid, $ticketNumber, $item->seat_id, $reservation->event_id);

            $ticket = Ticket::create([
                'reservation_id' => $reservation->id,
                'seat_id' => $item->seat_id,
                'ticket_number' => $ticketNumber,
                'uuid' => $uuid,
                'hmac_signature' => $signature,
                'status' => 'issued',
            ]);

            $tickets->push($ticket);
        }

        return $tickets;
    }

    /**
     * Generate inline SVG QR code for the given ticket.
     */
    public function generateQrCodeSvg(Ticket $ticket, int $size = 200): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($size, 1),
            new SvgImageBackEnd()
        );

        $writer = new Writer($renderer);

        // QR Code contains JSON string with cryptographic signature
        $payload = $ticket->qr_json;

        return $writer->writeString($payload);
    }

    /**
     * Verify and check in a ticket presented at venue entrance.
     *
     * @param string $inputPayload (JSON string or UUID)
     * @param User $agentUser (Organizer or Admin)
     * @param int|null $currentEventId (Optional filter to ensure ticket matches expected event)
     * @return array{success: bool, code: string, message: string, ticket?: Ticket}
     */
    public function checkInTicket(string $inputPayload, User $agentUser, ?int $currentEventId = null): array
    {
        $ticketUuid = null;
        $providedSignature = null;

        // Try decoding as JSON payload first
        $decoded = json_decode($inputPayload, true);
        if (is_array($decoded) && isset($decoded['uuid'])) {
            $ticketUuid = $decoded['uuid'];
            $providedSignature = $decoded['sig'] ?? null;
        } else {
            // Assume input is raw UUID
            $ticketUuid = trim($inputPayload);
        }

        $ticket = Ticket::where('uuid', $ticketUuid)
            ->with(['reservation.event.venue', 'reservation.user', 'seat.section'])
            ->first();

        if (!$ticket) {
            return [
                'success' => false,
                'code' => 'NOT_FOUND',
                'message' => 'Billet introuvable dans le système. Numéro ou QR code non reconnu.',
            ];
        }

        // Verify cryptographic signature
        if (!$ticket->verifySignature($providedSignature)) {
            return [
                'success' => false,
                'code' => 'INVALID_SIGNATURE',
                'message' => 'Alerte sécurité : La signature cryptographique HMAC-SHA256 est invalide. Billet contrefait !',
                'ticket' => $ticket,
            ];
        }

        $event = $ticket->reservation->event;

        // Verify that the event matches if a specific event was targeted
        if ($currentEventId !== null && (int) $event->id !== (int) $currentEventId) {
            return [
                'success' => false,
                'code' => 'WRONG_EVENT',
                'message' => "Ce billet est valide pour un autre événement : « {$event->title} ».",
                'ticket' => $ticket,
            ];
        }

        // Access Control: Organizer can only check-in tickets for their own events (Admin can check all)
        if (!$agentUser->isAdmin() && (int) $event->organizer_id !== (int) $agentUser->id) {
            return [
                'success' => false,
                'code' => 'UNAUTHORIZED_ORGANIZER',
                'message' => 'Accès refusé : Vous n\'êtes pas l\'organisateur de cet événement.',
                'ticket' => $ticket,
            ];
        }

        // Status checks
        if ($ticket->isCheckedIn()) {
            return [
                'success' => false,
                'code' => 'ALREADY_USED',
                'message' => 'Attention : Billet DÉJÀ UTILISÉ le ' . $ticket->checked_in_at->format('d/m/Y à H:i:s') . ' par l\'agent #' . ($ticket->checked_in_by_user_id ?? 'N/A') . '.',
                'ticket' => $ticket,
            ];
        }

        if ($ticket->isRevoked()) {
            return [
                'success' => false,
                'code' => 'REVOKED',
                'message' => 'Ce billet a été révoqué ou annulé par l\'organisateur.',
                'ticket' => $ticket,
            ];
        }

        // Successfully check-in
        $ticket->checkIn($agentUser->id);

        return [
            'success' => true,
            'code' => 'VALID',
            'message' => 'Entrée validée avec succès ! Bon spectacle.',
            'ticket' => $ticket->fresh(['checkedInBy', 'reservation.user', 'seat.section', 'reservation.event.venue']),
        ];
    }
}
