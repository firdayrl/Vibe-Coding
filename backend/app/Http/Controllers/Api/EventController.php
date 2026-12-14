<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\UpdateEventRequest;
use App\Models\Event;
use App\Services\EventService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EventController extends Controller
{
    public function __construct(private readonly EventService $eventService)
    {
    }

    public function index(): JsonResponse
    {
        $events = Event::query()
            ->withCount('registrations')
            ->whereNull('deleted_at')
            ->orderBy('starts_at')
            ->get()
            ->map(fn (Event $event) => $this->eventPayload($event));

        return $this->success('Daftar event berhasil diambil.', $events->values());
    }

    public function show(Event $event): JsonResponse
    {
        if ($event->deleted_at !== null) {
            return $this->failure('Event tidak ditemukan.', 'NOT_FOUND', 404);
        }

        return $this->success('Detail event berhasil diambil.', $this->eventPayload($event));
    }

    public function store(StoreEventRequest $request): JsonResponse
    {
        $event = $this->eventService->createEvent(
            $request->validated(),
            $request->user()
        );

        return $this->success('Event berhasil dibuat.', $this->eventPayload($event), 201);
    }

    public function update(UpdateEventRequest $request, Event $event): JsonResponse
    {
        $validated = $request->validated();

        if (($validated['status'] ?? null) === 'dibatalkan') {
            $event = $this->eventService->cancelEvent($event, $request->user());
        } else {
            $event = $this->eventService->updateEvent(
                $event,
                $validated,
                $request->user()
            );
        }

        return $this->success('Event berhasil diperbarui.', $this->eventPayload($event));
    }

    public function destroy(Request $request, Event $event): JsonResponse
    {
        return DB::transaction(function () use ($request, $event): JsonResponse {
            $lockedEvent = Event::withTrashed()
                ->whereKey($event->getKey())
                ->lockForUpdate()
                ->first();

            if (! $lockedEvent || $lockedEvent->deleted_at !== null) {
                return $this->failure('Event tidak ditemukan.', 'NOT_FOUND', 404);
            }

            if ($lockedEvent->registrations()->exists()) {
                return $this->failure(
                    'Event memiliki peserta terdaftar dan tidak dapat dihapus. Batalkan event untuk mempertahankan data peserta dan tiket.',
                    'EVENT_HAS_REGISTRATIONS',
                    409
                );
            }

            $lockedEvent->delete();

            return $this->success('Event berhasil dihapus.');
        }, 3);
    }

    private function eventPayload(Event $event): array
    {
        $now = now(config('app.timezone'));
        $label = 'Tidak Aktif';

        if ($event->deleted_at !== null) {
            $label = 'Tidak Aktif';
        } elseif ($event->status === 'dibatalkan') {
            $label = 'Dibatalkan';
        } elseif ($now->greaterThan($event->ends_at)) {
            $label = 'Tidak Aktif';
        } elseif ($event->remaining_quota === 0) {
            $label = 'Kuota Penuh';
        } else {
            $label = 'Aktif';
        }

        return [
            'id' => $event->id,
            'name' => $event->name,
            'description' => $event->description,
            'organizer' => $event->organizer,
            'location' => $event->location,
            'starts_at' => $event->starts_at?->toIso8601String(),
            'ends_at' => $event->ends_at?->toIso8601String(),
            'quota' => $event->quota,
            'remaining_quota' => $event->remaining_quota,
            'registrations_count' => $event->registrations_count
                ?? $event->registrations()->count(),
            'status' => $event->status,
            'deleted_at' => $event->deleted_at?->toIso8601String(),
            'cancelled_at' => $event->cancelled_at?->toIso8601String(),
            'cancelled_by' => $event->cancelledBy
                ? ['id' => $event->cancelledBy->id, 'name' => $event->cancelledBy->name]
                : null,
            'label_katalog' => $label,
        ];
    }
}
