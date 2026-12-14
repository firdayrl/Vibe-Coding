<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckInRequest;
use App\Models\Event;
use App\Models\Registration;
use App\Models\Ticket;
use App\Models\EventCommittee;
use App\Services\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function __construct(private readonly TicketService $ticketService)
    {
    }

    public function mine(Request $request, Ticket $ticket): JsonResponse
    {
        $registration = Registration::query()
            ->with([
                'event' => fn ($query) => $query->withTrashed(),
                'user',
            ])
            ->find($ticket->registration_id);

        if (! $registration || (int) $registration->user_id !== (int) $request->user()->getKey()) {
            return $this->failure('Ticket tidak ditemukan.', 'NOT_FOUND', 404);
        }

        $event = $registration->event;
        $eventInvalidated = ! $event
            || $event->deleted_at !== null
            || $event->status === 'dibatalkan';
        $displayStatus = $eventInvalidated ? 'tidak_berlaku' : $ticket->status;

        return $this->success('Detail tiket berhasil diambil.', [
            'id' => $ticket->id,
            'status' => $ticket->status,
            'status_tampilan' => $displayStatus,
            'qr_token' => $eventInvalidated ? null : $ticket->qr_token,
            'checked_in_at' => $ticket->checked_in_at?->toIso8601String(),
            'event' => $event ? [
                'id' => $event->id,
                'name' => $event->name,
                'organizer' => $event->organizer,
                'location' => $event->location,
                'starts_at' => $event->starts_at?->toIso8601String(),
                'ends_at' => $event->ends_at?->toIso8601String(),
            ] : null,
            'participant' => $registration->user ? [
                'nim' => $registration->user->nim,
                'name' => $registration->user->name,
            ] : null,
        ]);
    }

    public function checkIn(CheckInRequest $request, Event $event): JsonResponse
    {
        $ticketLookup = Ticket::query()
            ->where('qr_token', $request->string('qr_token')->toString())
            ->first();

        if (! $ticketLookup) {
            return $this->failure('QR token tidak valid.', 'NOT_FOUND', 404);
        }

        $registration = Registration::query()
            ->find($ticketLookup->registration_id);

        if (! $registration || (int) $registration->event_id !== (int) $event->getKey()) {
            return $this->failure(
                'QR token bukan milik event yang divalidasi.',
                'TICKET_EVENT_MISMATCH',
                422
            );
        }

        $ticket = $this->ticketService->checkIn(
            $request->string('qr_token')->toString(),
            $request->user()
        );

        $participant = $registration->user;

        return $this->success('Check-in berhasil.', [
            'ticket_id' => $ticket->id,
            'status' => $ticket->status,
            'checked_in_at' => $ticket->checked_in_at?->toIso8601String(),
            'participant' => $participant ? [
                'nim' => $participant->nim,
                'name' => $participant->name,
            ] : null,
        ]);
    }

    public function validateCheckIn(CheckInRequest $request, Event $event): JsonResponse
    {
        if ($request->user()->role === 'panitia') {
            $assigned = EventCommittee::query()
                ->where('event_id', $event->getKey())
                ->where('user_id', $request->user()->getKey())
                ->exists();

            if (! $assigned) {
                return $this->failure(
                    'Panitia tidak ditugaskan pada event tersebut.',
                    'NOT_ASSIGNED',
                    403
                );
            }
        }

        if ($event->deleted_at !== null || $event->status !== 'aktif') {
            return $this->failure(
                'Tiket tidak berlaku karena event dibatalkan atau dihapus.',
                'TICKET_INVALIDATED',
                409
            );
        }

        $ticket = Ticket::query()
            ->where('qr_token', $request->string('qr_token')->toString())
            ->first();

        if (! $ticket) {
            return $this->failure('QR token tidak valid.', 'NOT_FOUND', 404);
        }

        $registration = Registration::query()
            ->with('user')
            ->find($ticket->registration_id);

        if (! $registration || ! $registration->user) {
            return $this->failure('Tiket tidak terkait dengan pendaftaran yang valid.', 'NOT_FOUND', 404);
        }

        if ((int) $registration->event_id !== (int) $event->getKey()) {
            return $this->failure(
                'QR token bukan milik event yang divalidasi.',
                'TICKET_EVENT_MISMATCH',
                422
            );
        }

        if ($ticket->status !== 'aktif') {
            return $this->failure('QR token sudah digunakan.', 'TICKET_ALREADY_USED', 409);
        }

        $now = now(config('app.timezone'));
        if ($now->lessThan($event->starts_at->copy()->subHour())) {
            return $this->failure('Waktu check-in belum dibuka.', 'CHECK_IN_NOT_OPEN', 409);
        }

        if ($now->greaterThan($event->ends_at)) {
            return $this->failure('Waktu check-in sudah ditutup.', 'CHECK_IN_CLOSED', 409);
        }

        return $this->success('QR token valid. Konfirmasi check-in untuk melanjutkan.', [
            'ticket_id' => $ticket->id,
            'ticket_status' => $ticket->status,
            'registration_id' => $registration->id,
            'registration_status' => 'terdaftar',
            'event' => [
                'id' => $event->id,
                'name' => $event->name,
            ],
            'participant' => [
                'name' => $registration->user->name,
                'nim' => $registration->user->nim,
            ],
        ]);
    }

    public function participants(Request $request, Event $event): JsonResponse
    {
        if ($request->user()->role === 'panitia') {
            $assigned = EventCommittee::query()
                ->where('event_id', $event->getKey())
                ->where('user_id', $request->user()->getKey())
                ->exists();

            if (! $assigned) {
                return $this->failure(
                    'Panitia tidak ditugaskan pada event tersebut.',
                    'NOT_ASSIGNED',
                    403
                );
            }
        }

        $participants = Registration::query()
            ->where('event_id', $event->getKey())
            ->with(['user', 'ticket'])
            ->orderBy('registered_at')
            ->get()
            ->map(fn (Registration $registration) => [
                'registration_id' => $registration->id,
                'nim' => $registration->user?->nim,
                'name' => $registration->user?->name,
                'event_name' => $event->name,
                'registered_at' => $registration->registered_at?->toIso8601String(),
                'registration_status' => 'terdaftar',
                'ticket_status' => $registration->ticket?->status,
                'check_in_status' => $registration->ticket?->status === 'sudah_check_in'
                    ? 'sudah_check_in'
                    : 'belum_check_in',
                'checked_in_at' => $registration->ticket?->checked_in_at?->toIso8601String(),
            ]);

        return $this->success('Daftar peserta berhasil diambil.', $participants);
    }
}
