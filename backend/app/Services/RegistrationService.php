<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Registration;
use App\Models\Ticket;
use App\Models\User;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class RegistrationService
{
    public function register(Event $event, User $student): Ticket
    {
        if ($student->role !== 'mahasiswa') {
            throw new InvalidArgumentException('Hanya mahasiswa yang dapat mendaftar event.');
        }

        if (! $student->exists) {
            throw new DomainException('Mahasiswa tidak ditemukan.');
        }

        try {
            return DB::transaction(function () use ($event, $student): Ticket {
                $lockedEvent = Event::query()
                    ->whereKey($event->getKey())
                    ->lockForUpdate()
                    ->first();

                if (! $lockedEvent) {
                    throw new DomainException('Event tidak ditemukan atau sudah dihapus.');
                }

                if ($lockedEvent->deleted_at !== null) {
                    throw new DomainException('Event tidak dapat diikuti.');
                }

                if ($lockedEvent->status !== 'aktif') {
                    throw new DomainException('Event tidak aktif.');
                }

                $now = now(config('app.timezone'));

                if ($now->greaterThanOrEqualTo($lockedEvent->starts_at)) {
                    throw new DomainException('Pendaftaran sudah ditutup.');
                }

                if ($lockedEvent->remaining_quota <= 0) {
                    throw new DomainException('Kuota event sudah habis.');
                }

                $existingRegistration = Registration::query()
                    ->where('event_id', $lockedEvent->getKey())
                    ->where('user_id', $student->getKey())
                    ->lockForUpdate()
                    ->first();

                if ($existingRegistration) {
                    throw new DomainException('Mahasiswa sudah terdaftar pada event ini.');
                }

                $affected = DB::table('events')
                    ->where('id', $lockedEvent->getKey())
                    ->where('remaining_quota', '>', 0)
                    ->decrement('remaining_quota');

                if ($affected !== 1) {
                    throw new DomainException('Kuota event sudah habis.');
                }

                $registration = new Registration();
                $registration->event_id = $lockedEvent->getKey();
                $registration->user_id = $student->getKey();
                $registration->registered_at = $now;
                $registration->save();

                return $this->createTicket($registration);
            }, 3);
        } catch (QueryException $exception) {
            if ($this->isDuplicateRegistration($exception)) {
                throw new DomainException('Mahasiswa sudah terdaftar pada event ini.');
            }

            if ($this->isDeadlockOrLockTimeout($exception)) {
                throw new RuntimeException('SERVICE_UNAVAILABLE', 503);
            }

            throw $exception;
        } catch (Throwable $exception) {
            if ($this->isDeadlockOrLockTimeout($exception)) {
                throw new RuntimeException('SERVICE_UNAVAILABLE', 503);
            }

            throw $exception;
        }
    }

    private function createUniqueQrToken(): string
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $qrToken = bin2hex(random_bytes(32));

            $existingTicket = Ticket::query()
                ->where('qr_token', $qrToken)
                ->lockForUpdate()
                ->first();

            if (! $existingTicket) {
                return $qrToken;
            }
        }

        throw new RuntimeException('QR token unik tidak dapat dibuat.');
    }

    private function createTicket(Registration $registration): Ticket
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $ticket = new Ticket();
            $ticket->registration_id = $registration->getKey();
            $ticket->qr_token = $this->createUniqueQrToken();
            $ticket->status = 'aktif';
            $ticket->checked_in_at = null;
            $ticket->checked_in_by = null;

            try {
                $ticket->save();

                return $ticket;
            } catch (QueryException $exception) {
                if (! $this->isDuplicateQrToken($exception)) {
                    throw $exception;
                }
            }
        }

        throw new RuntimeException('QR token unik tidak dapat dibuat.');
    }

    private function isDuplicateRegistration(QueryException $exception): bool
    {
        $message = strtolower($exception->getMessage());

        return str_contains($message, 'uq_registrations_event_user');
    }

    private function isDuplicateQrToken(QueryException $exception): bool
    {
        $message = strtolower($exception->getMessage());

        return str_contains($message, 'uq_tickets_qr_token');
    }

    private function isDeadlockOrLockTimeout(Throwable $exception): bool
    {
        $message = strtolower($exception->getMessage());

        if (str_contains($message, 'deadlock')
            || str_contains($message, 'lock wait timeout')) {
            return true;
        }

        $errorInfo = $exception instanceof QueryException
            ? $exception->errorInfo
            : null;

        if (! is_array($errorInfo)) {
            return false;
        }

        $sqlState = (string) ($errorInfo[0] ?? '');
        $driverCode = (int) ($errorInfo[1] ?? 0);

        return $sqlState === '40001'
            || $sqlState === 'HY000' && $driverCode === 1205
            || $driverCode === 1213
            || $driverCode === 1205;
    }
}
