<?php

namespace App\Services;

use App\Models\EventCommittee;
use App\Models\Registration;
use App\Models\Ticket;
use App\Models\User;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class TicketService
{
    public function checkIn(string $qrToken, User $actor): Ticket
    {
        if (! preg_match('/\A[a-f0-9]{64}\z/', $qrToken)) {
            throw new DomainException('QR token tidak valid.');
        }

        if (! $actor->exists) {
            throw new InvalidArgumentException('Petugas tidak ditemukan.');
        }

        if (! in_array($actor->role, ['admin', 'panitia'], true)) {
            throw new InvalidArgumentException('Petugas tidak memiliki hak check-in.');
        }

        try {
            return DB::transaction(function () use ($qrToken, $actor): Ticket {
                $ticketLookup = Ticket::query()
                    ->where('qr_token', $qrToken)
                    ->first();

                if (! $ticketLookup) {
                    throw new DomainException('QR token tidak valid.');
                }

                $registration = Registration::query()
                    ->whereKey($ticketLookup->registration_id)
                    ->first();

                if (! $registration) {
                    throw new DomainException('Tiket tidak terkait dengan pendaftaran yang valid.');
                }

                $event = \App\Models\Event::withTrashed()
                    ->whereKey($registration->event_id)
                    ->sharedLock()
                    ->first();

                if (! $event) {
                    throw new DomainException('Event tidak ditemukan.');
                }

                if ($event->deleted_at !== null || $event->status !== 'aktif') {
                    throw new DomainException('Tiket tidak berlaku karena event dibatalkan atau dihapus.');
                }

                $lockedTicket = Ticket::query()
                    ->whereKey($ticketLookup->getKey())
                    ->lockForUpdate()
                    ->first();

                if (! $lockedTicket) {
                    throw new DomainException('Tiket tidak ditemukan.');
                }

                if ($lockedTicket->status !== 'aktif') {
                    throw new DomainException('QR token sudah digunakan.');
                }

                if ($actor->role === 'panitia') {
                    $assigned = EventCommittee::query()
                        ->where('event_id', $event->getKey())
                        ->where('user_id', $actor->getKey())
                        ->exists();

                    if (! $assigned) {
                        throw new DomainException('Panitia tidak ditugaskan pada event tersebut.');
                    }
                }

                $now = now(config('app.timezone'));
                $checkInOpensAt = $event->starts_at->copy()->subHour();

                if ($now->lessThan($checkInOpensAt)) {
                    throw new DomainException('Waktu check-in belum dibuka.');
                }

                if ($now->greaterThan($event->ends_at)) {
                    throw new DomainException('Waktu check-in sudah ditutup.');
                }

                $affected = DB::table('tickets')
                    ->where('id', $lockedTicket->getKey())
                    ->where('status', 'aktif')
                    ->update([
                        'status' => 'sudah_check_in',
                        'checked_in_at' => $now,
                        'checked_in_by' => $actor->getKey(),
                        'updated_at' => $now,
                    ]);

                if ($affected !== 1) {
                    throw new DomainException('QR token sudah digunakan.');
                }

                $lockedTicket->refresh();

                return $lockedTicket;
            }, 3);
        } catch (QueryException $exception) {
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
