<?php

namespace App\Services;

use App\Models\Event;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use DomainException;

class EventService
{
    public function createEvent(array $data, User $actor): Event
    {
        $this->assertAdmin($actor);

        $attributes = $this->validateEventData($data, true);

        return DB::transaction(function () use ($attributes): Event {
            $event = new Event();
            $event->name = $attributes['name'];
            $event->description = $attributes['description'];
            $event->organizer = $attributes['organizer'];
            $event->location = $attributes['location'];
            $event->starts_at = $attributes['starts_at'];
            $event->ends_at = $attributes['ends_at'];
            $event->quota = $attributes['quota'];
            $event->remaining_quota = $attributes['quota'];
            $event->status = 'aktif';
            $event->cancelled_at = null;
            $event->cancelled_by = null;
            $event->save();

            return $event;
        }, 3);
    }

    public function updateEvent(Event $event, array $data, User $actor): Event
    {
        $this->assertAdmin($actor);

        return DB::transaction(function () use ($event, $data): Event {
            $lockedEvent = Event::withTrashed()
                ->whereKey($event->getKey())
                ->lockForUpdate()
                ->first();

            if (! $lockedEvent) {
                throw new DomainException('Event tidak ditemukan.');
            }

            if ($lockedEvent->deleted_at !== null) {
                throw new DomainException('Event tidak dapat diperbarui karena sudah dihapus.');
            }

            if ($lockedEvent->status === 'dibatalkan') {
                throw new DomainException('Event yang dibatalkan tidak dapat diperbarui.');
            }

            if (now(config('app.timezone'))->greaterThanOrEqualTo($lockedEvent->ends_at)) {
                throw new DomainException('Event yang sudah berakhir tidak dapat diperbarui.');
            }

            $allowedKeys = [
                'name',
                'description',
                'organizer',
                'location',
                'starts_at',
                'ends_at',
                'quota',
            ];
            $changes = array_intersect_key($data, array_flip($allowedKeys));

            $merged = [
                'name' => array_key_exists('name', $changes) ? $changes['name'] : $lockedEvent->name,
                'description' => array_key_exists('description', $changes) ? $changes['description'] : $lockedEvent->description,
                'organizer' => array_key_exists('organizer', $changes) ? $changes['organizer'] : $lockedEvent->organizer,
                'location' => array_key_exists('location', $changes) ? $changes['location'] : $lockedEvent->location,
                'starts_at' => array_key_exists('starts_at', $changes) ? $changes['starts_at'] : $lockedEvent->starts_at,
                'ends_at' => array_key_exists('ends_at', $changes) ? $changes['ends_at'] : $lockedEvent->ends_at,
                'quota' => array_key_exists('quota', $changes) ? $changes['quota'] : $lockedEvent->quota,
            ];

            $attributes = $this->validateEventData($merged, false);

            if (array_key_exists('quota', $changes)) {
                $registeredCount = $lockedEvent->registrations()->count();

                if ($attributes['quota'] < $registeredCount) {
                    throw new DomainException(
                        'Kuota baru tidak boleh lebih kecil dari jumlah pendaftaran yang sudah berhasil.'
                    );
                }

                $lockedEvent->quota = $attributes['quota'];
                $lockedEvent->remaining_quota = $attributes['quota'] - $registeredCount;
            }

            $lockedEvent->name = $attributes['name'];
            $lockedEvent->description = $attributes['description'];
            $lockedEvent->organizer = $attributes['organizer'];
            $lockedEvent->location = $attributes['location'];
            $lockedEvent->starts_at = $attributes['starts_at'];
            $lockedEvent->ends_at = $attributes['ends_at'];
            $lockedEvent->save();

            return $lockedEvent;
        }, 3);
    }

    public function cancelEvent(Event $event, User $actor): Event
    {
        $this->assertAdmin($actor);

        return DB::transaction(function () use ($event, $actor): Event {
            $lockedEvent = Event::withTrashed()
                ->whereKey($event->getKey())
                ->lockForUpdate()
                ->first();

            if (! $lockedEvent) {
                throw new DomainException('Event tidak ditemukan.');
            }

            if ($lockedEvent->deleted_at !== null) {
                throw new DomainException('Event yang sudah dihapus tidak dapat dibatalkan.');
            }

            if ($lockedEvent->status === 'dibatalkan') {
                throw new DomainException('Event sudah dibatalkan.');
            }

            if (now(config('app.timezone'))->greaterThanOrEqualTo($lockedEvent->ends_at)) {
                throw new DomainException('Event yang sudah berakhir tidak dapat dibatalkan.');
            }

            $lockedEvent->status = 'dibatalkan';
            $lockedEvent->cancelled_at = now(config('app.timezone'));
            $lockedEvent->cancelled_by = $actor->getKey();
            $lockedEvent->save();

            return $lockedEvent;
        }, 3);
    }

    public function updateQuota(Event $event, int $quota, User $actor): Event
    {
        $this->assertAdmin($actor);

        if ($quota <= 0) {
            throw new InvalidArgumentException('Kuota event harus bernilai positif.');
        }

        return DB::transaction(function () use ($event, $quota): Event {
            $lockedEvent = Event::withTrashed()
                ->whereKey($event->getKey())
                ->lockForUpdate()
                ->first();

            if (! $lockedEvent) {
                throw new DomainException('Event tidak ditemukan.');
            }

            if ($lockedEvent->deleted_at !== null) {
                throw new DomainException('Kuota event yang sudah dihapus tidak dapat diperbarui.');
            }

            if ($lockedEvent->status === 'dibatalkan') {
                throw new DomainException('Kuota event yang dibatalkan tidak dapat diperbarui.');
            }

            if (now(config('app.timezone'))->greaterThanOrEqualTo($lockedEvent->ends_at)) {
                throw new DomainException('Kuota event yang sudah berakhir tidak dapat diperbarui.');
            }

            $registeredCount = $lockedEvent->registrations()->count();

            if ($quota < $registeredCount) {
                throw new DomainException(
                    'Kuota baru tidak boleh lebih kecil dari jumlah pendaftaran yang sudah berhasil.'
                );
            }

            $lockedEvent->quota = $quota;
            $lockedEvent->remaining_quota = $quota - $registeredCount;
            $lockedEvent->save();

            return $lockedEvent;
        }, 3);
    }

    public function decreaseRemainingQuota(Event $event): bool
    {
        return DB::transaction(function () use ($event): bool {
            $lockedEvent = Event::withTrashed()
                ->whereKey($event->getKey())
                ->lockForUpdate()
                ->first();

            if (! $lockedEvent) {
                throw new DomainException('Event tidak ditemukan.');
            }

            if ($lockedEvent->deleted_at !== null || $lockedEvent->status !== 'aktif') {
                throw new DomainException('Event tidak aktif.');
            }

            if (now(config('app.timezone'))->greaterThanOrEqualTo($lockedEvent->starts_at)) {
                throw new DomainException('Pendaftaran sudah ditutup.');
            }

            if ($lockedEvent->remaining_quota <= 0) {
                throw new DomainException('Kuota event sudah habis.');
            }

            $affected = DB::table('events')
                ->where('id', $lockedEvent->getKey())
                ->where('remaining_quota', '>', 0)
                ->decrement('remaining_quota');

            if ($affected !== 1) {
                throw new DomainException('Kuota event tidak dapat dikurangi.');
            }

            return true;
        }, 3);
    }

    private function assertAdmin(User $actor): void
    {
        if ($actor->role !== 'admin') {
            throw new InvalidArgumentException('Hanya admin yang dapat mengelola event.');
        }
    }

    private function validateEventData(array $data, bool $requireAll): array
    {
        $required = [
            'name',
            'description',
            'organizer',
            'location',
            'starts_at',
            'ends_at',
            'quota',
        ];

        if ($requireAll) {
            foreach ($required as $key) {
                if (! array_key_exists($key, $data) || $data[$key] === null || $data[$key] === '') {
                    throw new InvalidArgumentException("Atribut {$key} wajib diisi.");
                }
            }
        }

        foreach (['name' => 150, 'organizer' => 150, 'location' => 200] as $key => $length) {
            if (array_key_exists($key, $data) && is_string($data[$key]) && mb_strlen($data[$key]) > $length) {
                throw new InvalidArgumentException("Atribut {$key} maksimal {$length} karakter.");
            }
        }

        foreach (['name', 'description', 'organizer', 'location'] as $key) {
            if (array_key_exists($key, $data) && ! is_string($data[$key])) {
                throw new InvalidArgumentException("Atribut {$key} harus berupa string.");
            }
        }

        foreach (['name', 'description', 'organizer', 'location'] as $key) {
            if (array_key_exists($key, $data)
                && is_string($data[$key])
                && trim($data[$key]) === '') {
                throw new InvalidArgumentException("Atribut {$key} tidak boleh kosong.");
            }
        }

        try {
            $timezone = config('app.timezone');
            $startsAt = CarbonImmutable::parse((string) $data['starts_at'], $timezone)
                ->setTimezone($timezone);
            $endsAt = CarbonImmutable::parse((string) $data['ends_at'], $timezone)
                ->setTimezone($timezone);
        } catch (\Throwable) {
            throw new InvalidArgumentException('starts_at dan ends_at harus berupa tanggal yang valid.');
        }

        if (! $endsAt->greaterThan($startsAt)) {
            throw new InvalidArgumentException('ends_at harus lebih besar dari starts_at.');
        }

        $quota = filter_var($data['quota'], FILTER_VALIDATE_INT);
        if ($quota === false || $quota <= 0) {
            throw new InvalidArgumentException('Kuota event harus bernilai positif.');
        }

        return [
            'name' => $data['name'],
            'description' => $data['description'],
            'organizer' => $data['organizer'],
            'location' => $data['location'],
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'quota' => $quota,
        ];
    }
}
