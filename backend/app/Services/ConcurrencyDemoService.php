<?php

namespace App\Services;

use App\Exceptions\ConcurrencyDemoClientUnavailableException;
use App\Exceptions\ConcurrencyDemoAlreadyRunningException;
use App\Exceptions\ConcurrencyWorkersUnavailableException;
use App\Models\Event;
use App\Models\Registration;
use App\Models\Ticket;
use App\Models\User;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Pool;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\TransferStats;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ConcurrencyDemoService
{
    private const STUDENT_COUNT = 100;

    private const QUOTA = 5;

    private const WORKER_PORTS = [8010, 8011, 8012, 8013, 8014, 8015, 8016, 8017];

    public function run(): array
    {
        $lock = Cache::lock('campusevent:concurrency-demo', 300);
        if (! $lock->get()) {
            throw new ConcurrencyDemoAlreadyRunningException();
        }

        $previousTimeLimit = (int) ini_get('max_execution_time');
        $timeLimitRaised = false;

        try {
            if ($previousTimeLimit > 0 && $previousTimeLimit < 120) {
                if (! set_time_limit(120)) {
                    throw new RuntimeException('Batas waktu PHP tidak dapat diperpanjang untuk simulasi.');
                }
                $timeLimitRaised = true;
            }

            if (! extension_loaded('curl')) {
                throw new ConcurrencyDemoClientUnavailableException();
            }

            $client = $this->makeClient();
            $workers = $this->workerOrigins();
            $this->assertWorkersAvailable($client, $workers);

            return $this->runWithWorkers($client, $workers);
        } finally {
            if ($timeLimitRaised) {
                set_time_limit($previousTimeLimit);
            }
            $lock->release();
        }
    }

    private function runWithWorkers(Client $client, array $workers): array
    {
        $startedAt = hrtime(true);
        $fixtures = $this->createFixtures();
        $requestResults = [];
        $requestDurations = [];
        $requestsDispatched = 0;
        $requestsPerWorker = array_fill_keys(array_keys($workers), 0);
        $executionError = null;
        $databaseSnapshot = null;
        $cleanup = [
            'success' => false,
            'temporary_users_removed' => 0,
            'temporary_event_removed' => false,
            'temporary_tokens_removed' => 0,
            'error' => null,
            'remaining' => null,
        ];
        $requestStartedAt = hrtime(true);

        try {
            try {
                $this->sendRegistrationRequests(
                    $client,
                    $workers,
                    $fixtures,
                    $requestResults,
                    $requestDurations,
                    $requestsDispatched,
                    $requestsPerWorker
                );
                $databaseSnapshot = $this->readRunResults($fixtures['event_id']);
            } catch (Throwable $exception) {
                $executionError = 'Simulasi HTTP atau verifikasi database gagal.';
                Log::error('Concurrency demo execution failed.', [
                    'run_id' => $fixtures['run_id'],
                    'exception' => $exception,
                ]);
            }
        } finally {
            try {
                $cleanup = $this->cleanupFixtures($fixtures);
            } catch (Throwable $exception) {
                $cleanup['error'] = 'Pembersihan data demonstrasi tidak lengkap.';
                $cleanup['remaining'] = null;
                try {
                    $cleanup['remaining'] = $this->inspectFixtureResidue($fixtures);
                } catch (Throwable $inspectionException) {
                    $cleanup['verification_error'] = 'Data tersisa tidak dapat diverifikasi.';
                    Log::error('Concurrency demo residue verification failed.', [
                        'run_id' => $fixtures['run_id'],
                        'event_id' => $fixtures['event_id'],
                        'exception' => $inspectionException,
                    ]);
                }
                Log::critical('Concurrency demo cleanup failed.', [
                    'run_id' => $fixtures['run_id'],
                    'event_id' => $fixtures['event_id'],
                    'user_ids' => $fixtures['user_ids'],
                    'exception' => $exception,
                ]);
            }
        }

        ksort($requestResults);
        $responses = array_values($requestResults);
        $successful = count(array_filter(
            $responses,
            fn (array $response): bool => $response['status'] === 201
        ));
        $quotaRejected = count(array_filter(
            $responses,
            fn (array $response): bool => $response['status'] === 409
                && $response['error_code'] === 'QUOTA_EXHAUSTED'
        ));
        $unexpected = count($responses) - $successful - $quotaRejected;
        $requestDurationMs = (hrtime(true) - $requestStartedAt) / 1_000_000;
        $latencies = array_values($requestDurations);
        sort($latencies);

        $snapshot = $databaseSnapshot ?? [
            'remaining_quota' => null,
            'registrations' => null,
            'tickets' => null,
            'duplicate_registrations' => null,
            'unique_qr_tokens' => null,
            'negative_remaining_quota' => null,
        ];

        $oversold = ($snapshot['remaining_quota'] !== null && $snapshot['remaining_quota'] < 0)
            || ($snapshot['registrations'] !== null && $snapshot['registrations'] > self::QUOTA)
            || $successful > self::QUOTA;
        $cleanup['success'] = $cleanup['success']
            && $cleanup['temporary_users_removed'] === self::STUDENT_COUNT
            && $cleanup['temporary_event_removed']
            && $cleanup['temporary_tokens_removed'] === self::STUDENT_COUNT;

        $passed = $executionError === null
            && $requestsDispatched === self::STUDENT_COUNT
            && count($responses) === self::STUDENT_COUNT
            && $successful === self::QUOTA
            && $quotaRejected === self::STUDENT_COUNT - self::QUOTA
            && $unexpected === 0
            && $snapshot['remaining_quota'] === 0
            && $snapshot['registrations'] === self::QUOTA
            && $snapshot['tickets'] === self::QUOTA
            && $snapshot['duplicate_registrations'] === 0
            && $snapshot['unique_qr_tokens'] === self::QUOTA
            && $snapshot['negative_remaining_quota'] === 0
            && ! $oversold
            && $requestDurationMs <= 30_000
            && $cleanup['success'];

        return [
            'run_id' => $fixtures['run_id'],
            'worker_ports' => array_keys($workers),
            'requests_per_worker' => $requestsPerWorker,
            'passed' => $passed,
            'successful' => $successful,
            'rejected' => $quotaRejected,
            'unexpected_responses' => $unexpected,
            'remaining_quota' => $snapshot['remaining_quota'],
            'registrations_created' => $snapshot['registrations'],
            'tickets_created' => $snapshot['tickets'],
            'duplicate_registrations' => $snapshot['duplicate_registrations'],
            'unique_qr_tokens' => $snapshot['unique_qr_tokens'],
            'negative_remaining_quota' => $snapshot['negative_remaining_quota'],
            'duration_ms' => round($requestDurationMs, 2),
            'total_duration_ms' => round((hrtime(true) - $startedAt) / 1_000_000, 2),
            'p95_ms' => $this->percentile($latencies, 0.95),
            'p99_ms' => $this->percentile($latencies, 0.99),
            'overselling' => $oversold,
            'execution_error' => $executionError,
            'cleanup' => $cleanup,
            'requested_requests' => self::STUDENT_COUNT,
            'total_requests' => $requestsDispatched,
            'responses' => $responses,
        ];
    }

    protected function makeClient(): Client
    {
        return new Client([
            'connect_timeout' => 2,
            'timeout' => 30,
            'http_errors' => false,
            'allow_redirects' => false,
        ]);
    }

    private function workerOrigins(): array
    {
        $workers = [];
        foreach (self::WORKER_PORTS as $port) {
            $workers[$port] = 'http://127.0.0.1:'.$port;
        }

        return $workers;
    }

    private function assertWorkersAvailable(Client $client, array $workers): void
    {
        $unavailable = [];
        $requests = function () use ($client, $workers): \Generator {
            foreach ($workers as $port => $origin) {
                yield $port => function () use ($client, $origin) {
                    return $client->requestAsync('GET', $origin.'/api/v1/events', [
                        'headers' => ['Accept' => 'application/json'],
                        'connect_timeout' => 1,
                        'timeout' => 2,
                    ]);
                };
            }
        };

        $pool = new Pool($client, $requests(), [
            'concurrency' => count($workers),
            'fulfilled' => function (Response $response, int|string $port) use (&$unavailable): void {
                if ($response->getStatusCode() !== 200) {
                    $unavailable[] = (int) $port;
                }
            },
            'rejected' => function ($reason, int|string $port) use (&$unavailable): void {
                $unavailable[] = (int) $port;
            },
        ]);
        try {
            $pool->promise()->wait();
        } catch (Throwable $exception) {
            Log::warning('Concurrency demo worker preflight failed.', [
                'ports' => array_keys($workers),
                'exception' => $exception,
            ]);
            throw new ConcurrencyWorkersUnavailableException(array_keys($workers));
        }

        if ($unavailable !== []) {
            sort($unavailable);
            throw new ConcurrencyWorkersUnavailableException(array_values(array_unique($unavailable)));
        }
    }

    private function createFixtures(): array
    {
        do {
            $runId = (string) Str::uuid();
            $nimRunMarker = substr(str_replace('-', '', $runId), 0, 12);
            $eventName = 'CampusEvent Overselling Demo '.$runId;
            $nimPrefix = 'HC'.$nimRunMarker;
        } while (
            DB::table('events')->where('name', $eventName)->exists()
            || DB::table('users')->where('nim', 'like', $nimPrefix.'%')->exists()
        );

        $nims = [];
        $userIds = [];
        $tokenIds = [];
        $tokens = [];
        $eventId = null;
        $passwordHash = Hash::make(bin2hex(random_bytes(24)));

        DB::transaction(function () use (
            $runId,
            $nimRunMarker,
            $eventName,
            $passwordHash,
            &$nims,
            &$userIds,
            &$tokenIds,
            &$tokens,
            &$eventId
        ): void {
            $nims = [];
            $userIds = [];
            $tokenIds = [];
            $tokens = [];
            $eventId = null;

            $startsAt = now(config('app.timezone'))->addHour();
            $event = new Event();
            $event->name = $eventName;
            $event->description = 'Event sementara untuk demonstrasi concurrency.';
            $event->organizer = 'CampusEvent UAS Demo';
            $event->location = 'Lingkungan simulasi lokal';
            $event->starts_at = $startsAt;
            $event->ends_at = $startsAt->copy()->addHours(2);
            $event->quota = self::QUOTA;
            $event->remaining_quota = self::QUOTA;
            $event->status = 'aktif';
            $event->save();
            $eventId = (int) $event->getKey();

            for ($index = 1; $index <= self::STUDENT_COUNT; $index++) {
                $nim = 'HC'.$nimRunMarker.str_pad((string) $index, 3, '0', STR_PAD_LEFT);
                $user = new User();
                $user->nim = $nim;
                $user->username = null;
                $user->name = 'Demo Student '.$runId.' '.$index;
                $user->password = $passwordHash;
                $user->role = 'mahasiswa';
                $user->save();

                $token = $user->createToken('overselling-demo-'.$runId);
                $token->accessToken->expires_at = now()->addMinutes(15);
                $token->accessToken->save();

                $nims[] = $nim;
                $userIds[] = (int) $user->getKey();
                $tokenIds[] = (int) $token->accessToken->getKey();
                $tokens[] = $token->plainTextToken;
            }
        }, 3);

        return [
            'run_id' => $runId,
            'event_id' => $eventId,
            'event_name' => $eventName,
            'nims' => $nims,
            'user_ids' => $userIds,
            'token_ids' => $tokenIds,
            'tokens' => $tokens,
        ];
    }

    private function sendRegistrationRequests(
        Client $client,
        array $workers,
        array $fixtures,
        array &$requestResults,
        array &$requestDurations,
        int &$requestsDispatched,
        array &$requestsPerWorker
    ): void {
        $requests = function () use (
            $client,
            $workers,
            $fixtures,
            &$requestDurations,
            &$requestsDispatched,
            &$requestsPerWorker
        ): \Generator {
            foreach ($fixtures['tokens'] as $index => $token) {
                $workerPort = array_keys($workers)[$index % count($workers)];
                $origin = $workers[$workerPort];
                $uri = $origin.'/api/v1/events/'.$fixtures['event_id'].'/registrations';

                yield $index => function () use (
                    $client,
                    $uri,
                    $token,
                    $index,
                    $workerPort,
                    &$requestDurations,
                    &$requestsDispatched,
                    &$requestsPerWorker
                ) {
                    $requestsDispatched++;
                    $requestsPerWorker[$workerPort]++;

                    return $client->requestAsync('POST', $uri, [
                        'headers' => [
                            'Accept' => 'application/json',
                            'Authorization' => 'Bearer '.$token,
                            'Content-Type' => 'application/json',
                        ],
                        'body' => '{}',
                        'on_stats' => function (TransferStats $stats) use ($index, &$requestDurations): void {
                            $requestDurations[$index] = round($stats->getTransferTime() * 1000, 2);
                        },
                    ]);
                };
            }
        };

        $pool = new Pool($client, $requests(), [
            'concurrency' => count($workers),
            'fulfilled' => function (Response $response, int|string $index) use ($workers, &$requestResults): void {
                $body = json_decode((string) $response->getBody(), true);
                $workerPort = array_keys($workers)[$index % count($workers)];
                $requestResults[$index] = [
                    'student_number' => (int) $index + 1,
                    'worker_port' => $workerPort,
                    'status' => $response->getStatusCode(),
                    'error_code' => is_array($body) ? ($body['error_code'] ?? null) : null,
                    'duration_ms' => null,
                ];
            },
            'rejected' => function ($reason, int|string $index) use ($workers, &$requestResults): void {
                $response = $reason instanceof RequestException
                    ? $reason->getResponse()
                    : null;
                $body = $response ? json_decode((string) $response->getBody(), true) : null;
                $workerPort = array_keys($workers)[$index % count($workers)];
                $requestResults[$index] = [
                    'student_number' => (int) $index + 1,
                    'worker_port' => $workerPort,
                    'status' => $response?->getStatusCode(),
                    'error_code' => is_array($body) ? ($body['error_code'] ?? null) : 'TRANSPORT_ERROR',
                    'duration_ms' => null,
                ];
            },
        ]);

        $pool->promise()->wait();

        foreach ($requestResults as $index => &$requestResult) {
            $requestResult['duration_ms'] = $requestDurations[$index] ?? null;
        }
        unset($requestResult);
    }

    private function readRunResults(int $eventId): array
    {
        $remainingQuota = DB::table('events')
            ->where('id', $eventId)
            ->value('remaining_quota');
        $registrationCount = Registration::query()->where('event_id', $eventId)->count();
        $ticketQuery = Ticket::query()
            ->join('registrations', 'registrations.id', '=', 'tickets.registration_id')
            ->where('registrations.event_id', $eventId);
        $ticketCount = (clone $ticketQuery)->count();
        $uniqueQrTokens = (clone $ticketQuery)->distinct('tickets.qr_token')->count('tickets.qr_token');
        $duplicateRegistrations = DB::query()
            ->fromSub(
                DB::table('registrations')
                    ->select('event_id', 'user_id')
                    ->where('event_id', $eventId)
                    ->groupBy('event_id', 'user_id')
                    ->havingRaw('COUNT(*) > 1'),
                'duplicate_registrations'
            )
            ->count();

        return [
            'remaining_quota' => $remainingQuota === null ? null : (int) $remainingQuota,
            'registrations' => $registrationCount,
            'tickets' => $ticketCount,
            'duplicate_registrations' => $duplicateRegistrations,
            'unique_qr_tokens' => $uniqueQrTokens,
            'negative_remaining_quota' => (int) DB::table('events')
                ->where('id', $eventId)
                ->where('remaining_quota', '<', 0)
                ->count(),
        ];
    }

    private function cleanupFixtures(array $fixtures): array
    {
        $cleanup = DB::transaction(function () use ($fixtures): array {
            $event = DB::table('events')
                ->where('id', $fixtures['event_id'])
                ->where('name', $fixtures['event_name'])
                ->first();

            if (! $event) {
                throw new RuntimeException('Event sementara tidak ditemukan saat cleanup.');
            }

            $registrationIds = DB::table('registrations')
                ->where('event_id', $fixtures['event_id'])
                ->whereIn('user_id', $fixtures['user_ids'])
                ->pluck('id')
                ->all();

            $ticketsRemoved = $registrationIds === []
                ? 0
                : DB::table('tickets')->whereIn('registration_id', $registrationIds)->delete();
            $registrationsRemoved = DB::table('registrations')
                ->where('event_id', $fixtures['event_id'])
                ->whereIn('user_id', $fixtures['user_ids'])
                ->delete();

            $remainingRegistrations = DB::table('registrations')
                ->where('event_id', $fixtures['event_id'])
                ->count();
            if ($remainingRegistrations !== 0) {
                throw new RuntimeException('Event sementara memiliki pendaftaran di luar akun demo; event dipertahankan.');
            }

            $tokensRemoved = DB::table('personal_access_tokens')
                ->whereIn('id', $fixtures['token_ids'])
                ->where('tokenable_type', (new User())->getMorphClass())
                ->whereIn('tokenable_id', $fixtures['user_ids'])
                ->where('name', 'overselling-demo-'.$fixtures['run_id'])
                ->delete();

            $eventRemoved = DB::table('events')
                ->where('id', $fixtures['event_id'])
                ->where('name', $fixtures['event_name'])
                ->delete();
            if ($eventRemoved !== 1) {
                throw new RuntimeException('Event sementara tidak dapat dibersihkan dengan aman.');
            }

            $usersRemoved = User::query()
                ->whereIn('id', $fixtures['user_ids'])
                ->whereIn('nim', $fixtures['nims'])
                ->where('role', 'mahasiswa')
                ->delete();

            if ($usersRemoved !== self::STUDENT_COUNT
                || $tokensRemoved !== self::STUDENT_COUNT
                || $registrationsRemoved > self::STUDENT_COUNT
                || $ticketsRemoved > self::STUDENT_COUNT) {
                throw new RuntimeException('Jumlah data sementara yang dibersihkan tidak sesuai.');
            }

            return [
                'success' => true,
                'temporary_users_removed' => $usersRemoved,
                'temporary_event_removed' => true,
                'temporary_tokens_removed' => $tokensRemoved,
                'temporary_registrations_removed' => $registrationsRemoved,
                'temporary_tickets_removed' => $ticketsRemoved,
                'error' => null,
            ];
        }, 3);

        $cleanup['remaining'] = $this->inspectFixtureResidue($fixtures);
        $remainingCounts = [
            $cleanup['remaining']['event_count'],
            $cleanup['remaining']['user_count'],
            $cleanup['remaining']['token_count'],
            $cleanup['remaining']['registration_count'],
            $cleanup['remaining']['ticket_count'],
            $cleanup['remaining']['other_event_registration_count'],
        ];
        if (array_sum($remainingCounts) !== 0) {
            throw new RuntimeException('Cleanup verification detected remaining data for this run.');
        }

        return $cleanup;
    }

    private function inspectFixtureResidue(array $fixtures): array
    {
        $registrationQuery = DB::table('registrations')
            ->where('event_id', $fixtures['event_id'])
            ->whereIn('user_id', $fixtures['user_ids']);
        $registrationIds = (clone $registrationQuery)->pluck('id')->all();
        $ticketCount = $registrationIds === []
            ? 0
            : DB::table('tickets')->whereIn('registration_id', $registrationIds)->count();

        return [
            'event_count' => DB::table('events')
                ->where('id', $fixtures['event_id'])
                ->where('name', $fixtures['event_name'])
                ->count(),
            'user_count' => DB::table('users')->whereIn('id', $fixtures['user_ids'])->count(),
            'token_count' => DB::table('personal_access_tokens')
                ->whereIn('id', $fixtures['token_ids'])
                ->where('tokenable_type', (new User())->getMorphClass())
                ->whereIn('tokenable_id', $fixtures['user_ids'])
                ->where('name', 'overselling-demo-'.$fixtures['run_id'])
                ->count(),
            'registration_count' => $registrationQuery->count(),
            'ticket_count' => $ticketCount,
            'other_event_registration_count' => DB::table('registrations')
                ->where('event_id', $fixtures['event_id'])
                ->whereNotIn('user_id', $fixtures['user_ids'])
                ->count(),
        ];
    }

    private function percentile(array $sortedValues, float $percentile): ?float
    {
        if ($sortedValues === []) {
            return null;
        }

        $index = max(0, (int) ceil(count($sortedValues) * $percentile) - 1);

        return $sortedValues[$index];
    }
}
