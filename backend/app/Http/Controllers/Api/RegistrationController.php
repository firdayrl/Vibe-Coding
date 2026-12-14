<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Registration;
use App\Services\RegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RegistrationController extends Controller
{
    public function __construct(private readonly RegistrationService $registrationService)
    {
    }

    public function store(Request $request, Event $event): JsonResponse
    {
        if ($event->deleted_at !== null) {
            return $this->failure('Event tidak ditemukan.', 'NOT_FOUND', 404);
        }

        $ticket = $this->registrationService->register($event, $request->user());
        $registration = $ticket->registration;

        return $this->success('Pendaftaran berhasil.', [
            'registration' => [
                'id' => $registration->id,
                'event_id' => $registration->event_id,
                'registered_at' => $registration->registered_at?->toIso8601String(),
            ],
            'ticket' => [
                'id' => $ticket->id,
                'status' => $ticket->status,
                'qr_token' => $ticket->qr_token,
            ],
            'remaining_quota' => $event->refresh()->remaining_quota,
        ], 201);
    }

    public function mine(Request $request): JsonResponse
    {
        $registrations = Registration::query()
            ->where('user_id', $request->user()->getKey())
            ->with([
                'event' => fn ($query) => $query->withTrashed(),
                'ticket',
            ])
            ->orderByDesc('registered_at')
            ->get()
            ->map(function ($registration) {
                $event = $registration->event;
                $ticket = $registration->ticket;
                $eventInvalidated = ! $event
                    || $event->deleted_at !== null
                    || $event->status === 'dibatalkan';
                $statusTicket = $eventInvalidated
                    ? 'tidak_berlaku'
                    : ($ticket?->status ?? 'tidak_berlaku');

                return [
                    'id' => $registration->id,
                    'ticket_id' => $ticket?->id,
                    'event' => $event ? [
                        'id' => $event->id,
                        'name' => $event->name,
                        'starts_at' => $event->starts_at?->toIso8601String(),
                        'ends_at' => $event->ends_at?->toIso8601String(),
                    ] : null,
                    'registered_at' => $registration->registered_at?->toIso8601String(),
                    'status_tampilan' => $statusTicket,
                ];
            });

        return $this->success('Riwayat pendaftaran berhasil diambil.', $registrations);
    }
}
