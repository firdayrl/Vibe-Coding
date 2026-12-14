<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AssignCommitteeRequest;
use App\Models\Event;
use App\Models\EventCommittee;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EventCommitteeController extends Controller
{
    public function mine(Request $request): JsonResponse
    {
        $committees = EventCommittee::query()
            ->where('user_id', $request->user()->getKey())
            ->with('event')
            ->orderByDesc('assigned_at')
            ->get()
            ->map(fn (EventCommittee $committee) => [
                'event_id' => $committee->event_id,
                'event' => $committee->event ? [
                    'id' => $committee->event->id,
                    'name' => $committee->event->name,
                    'starts_at' => $committee->event->starts_at?->toIso8601String(),
                    'ends_at' => $committee->event->ends_at?->toIso8601String(),
                ] : null,
                'assigned_at' => $committee->assigned_at?->toIso8601String(),
            ]);

        return $this->success('Daftar penugasan berhasil diambil.', $committees);
    }

    public function index(Event $event): JsonResponse
    {
        $committees = EventCommittee::query()
            ->where('event_id', $event->getKey())
            ->with('user')
            ->orderBy('assigned_at')
            ->get()
            ->map(fn (EventCommittee $committee) => [
                'user_id' => $committee->user_id,
                'name' => $committee->user?->name,
                'username' => $committee->user?->username,
                'assigned_at' => $committee->assigned_at?->toIso8601String(),
            ]);

        return $this->success('Daftar panitia berhasil diambil.', $committees);
    }

    public function store(AssignCommitteeRequest $request, Event $event): JsonResponse
    {
        $target = User::query()->findOrFail($request->integer('user_id'));

        if ($target->role !== 'panitia') {
            return $this->failure('Pengguna yang ditugaskan bukan panitia.', 'USER_NOT_PANITIA', 422);
        }

        if ($event->deleted_at !== null || $event->status !== 'aktif') {
            return $this->failure('Event tidak aktif.', 'EVENT_NOT_ACTIVE', 409);
        }

        $committee = DB::transaction(function () use ($event, $target): EventCommittee {
            $lockedEvent = Event::query()
                ->whereKey($event->getKey())
                ->lockForUpdate()
                ->first();

            if (! $lockedEvent || $lockedEvent->deleted_at !== null || $lockedEvent->status !== 'aktif') {
                throw new \DomainException('Event tidak aktif.');
            }

            $existing = EventCommittee::query()
                ->where('event_id', $lockedEvent->getKey())
                ->where('user_id', $target->getKey())
                ->lockForUpdate()
                ->first();

            if ($existing) {
                throw new \DomainException('Panitia sudah ditugaskan pada event ini.');
            }

            $committee = new EventCommittee();
            $committee->event_id = $lockedEvent->getKey();
            $committee->user_id = $target->getKey();
            $committee->assigned_at = now(config('app.timezone'));
            $committee->save();

            return $committee;
        }, 3);

        return $this->success('Panitia berhasil ditugaskan.', [
            'event_id' => $committee->event_id,
            'user_id' => $committee->user_id,
            'assigned_at' => $committee->assigned_at?->toIso8601String(),
        ], 201);
    }

    public function destroy(Event $event, int $userId): JsonResponse
    {
        $committee = EventCommittee::query()
            ->where('event_id', $event->getKey())
            ->where('user_id', $userId)
            ->first();

        if (! $committee) {
            return $this->failure('Penugasan tidak ditemukan.', 'NOT_FOUND', 404);
        }

        $committee->delete();

        return $this->success('Penugasan berhasil dicabut.');
    }
}
