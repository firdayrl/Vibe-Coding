<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ConcurrencyDemoAlreadyRunningException;
use App\Exceptions\ConcurrencyDemoClientUnavailableException;
use App\Exceptions\ConcurrencyWorkersUnavailableException;
use App\Http\Controllers\Controller;
use App\Services\ConcurrencyDemoService;
use Illuminate\Http\JsonResponse;

class ConcurrencyDemoController extends Controller
{
    public function __invoke(ConcurrencyDemoService $demoService): JsonResponse
    {
        try {
            $result = $demoService->run();
        } catch (ConcurrencyDemoAlreadyRunningException $exception) {
            return $this->failure(
                'Simulasi lain sedang berjalan. Tunggu sampai selesai sebelum mencoba lagi.',
                'CONCURRENCY_DEMO_ALREADY_RUNNING',
                409
            );
        } catch (ConcurrencyWorkersUnavailableException $exception) {
            return $this->failure(
                'Worker simulasi tidak tersedia pada port '
                    .implode(', ', $exception->ports)
                    .'. Jalankan .\\scripts\\start-concurrency-workers.ps1 dari folder backend, lalu coba lagi.',
                'CONCURRENCY_WORKERS_UNAVAILABLE',
                503
            );
        } catch (ConcurrencyDemoClientUnavailableException $exception) {
            return $this->failure(
                $exception->getMessage(),
                'CONCURRENCY_HTTP_CLIENT_UNAVAILABLE',
                503
            );
        }

        if (! $result['cleanup']['success']) {
            $remaining = $result['cleanup']['remaining'] ?? [];
            $residueSummary = sprintf(
                'event=%s, akun=%s, token=%s, pendaftaran=%s, tiket=%s, pendaftaran lain pada event=%s',
                $remaining['event_count'] ?? '?',
                $remaining['user_count'] ?? '?',
                $remaining['token_count'] ?? '?',
                $remaining['registration_count'] ?? '?',
                $remaining['ticket_count'] ?? '?',
                $remaining['other_event_registration_count'] ?? '?'
            );

            return $this->failure(
                'Cleanup simulasi tidak lengkap. Run ID '.$result['run_id'].'. Data tersisa: '.$residueSummary.'. Periksa log aplikasi sebelum tindakan manual.',
                'DEMO_CLEANUP_FAILED',
                500,
                [
                    'run_id' => $result['run_id'],
                    'remaining' => $remaining,
                    'verification_error' => $result['cleanup']['verification_error'] ?? null,
                ]
            );
        }

        return $this->success(
            $result['passed'] ? 'Simulasi overselling lulus.' : 'Simulasi selesai; hasil tidak memenuhi kriteria lulus.',
            $result
        );
    }
}
