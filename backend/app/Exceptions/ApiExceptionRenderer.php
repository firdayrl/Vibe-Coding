<?php

namespace App\Exceptions;

use DomainException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;
use Illuminate\Http\JsonResponse;

class ApiExceptionRenderer
{
    public static function render(Throwable $exception): JsonResponse
    {
        if ($exception instanceof ValidationException) {
            return response()->json([
                'success' => false,
                'message' => 'Input tidak valid.',
                'error_code' => 'VALIDATION_ERROR',
                'errors' => $exception->errors(),
            ], 422);
        }

        if ($exception instanceof AuthenticationException) {
            return response()->json([
                'success' => false,
                'message' => 'Autentikasi diperlukan atau token tidak berlaku.',
                'error_code' => 'UNAUTHENTICATED',
            ], 401);
        }

        if ($exception instanceof ThrottleRequestsException) {
            return response()->json([
                'success' => false,
                'message' => 'Permintaan terlalu sering.',
                'error_code' => 'TOO_MANY_REQUESTS',
            ], 429);
        }

        if ($exception instanceof NotFoundHttpException) {
            return response()->json([
                'success' => false,
                'message' => 'Resource tidak ditemukan.',
                'error_code' => 'NOT_FOUND',
            ], 404);
        }

        if ($exception instanceof RuntimeException && (int) $exception->getCode() === 503) {
            return response()->json([
                'success' => false,
                'message' => 'Layanan sementara tidak tersedia.',
                'error_code' => 'SERVICE_UNAVAILABLE',
            ], 503);
        }

        if ($exception instanceof DomainException) {
            $message = $exception->getMessage();
            $normalizedMessage = mb_strtolower($message);
            $errorCode = 'NOT_FOUND';
            $status = 409;

            if (str_contains($message, 'Panitia sudah ditugaskan')) {
                $status = 409;
                $errorCode = 'COMMITTEE_ALREADY_ASSIGNED';
            } elseif (str_contains($message, 'tidak ditemukan') || str_contains($message, 'Tidak ditemukan')) {
                $status = 404;
                $errorCode = 'NOT_FOUND';
            } elseif (str_contains($message, 'Waktu check-in belum dibuka')) {
                $status = 409;
                $errorCode = 'CHECK_IN_NOT_OPEN';
            } elseif (str_contains($message, 'Waktu check-in sudah ditutup')) {
                $status = 409;
                $errorCode = 'CHECK_IN_CLOSED';
            } elseif (str_contains($message, 'Tiket tidak berlaku')) {
                $status = 409;
                $errorCode = 'TICKET_INVALIDATED';
            } elseif (str_contains($normalizedMessage, 'kuota')) {
                $status = 409;
                $errorCode = 'QUOTA_EXHAUSTED';
            } elseif (str_contains($message, 'terdaftar')) {
                $status = 409;
                $errorCode = 'ALREADY_REGISTERED';
            } elseif (str_contains($message, 'dibatalkan')
                || str_contains($message, 'tidak aktif')
                || str_contains($message, 'ditutup')
                || str_contains($message, 'dihapus')) {
                $status = 409;
                $errorCode = 'EVENT_NOT_ACTIVE';
            } elseif (str_contains($message, 'QR token')) {
                $status = 409;
                $errorCode = str_contains($message, 'digunakan')
                    ? 'TICKET_ALREADY_USED'
                    : 'NOT_FOUND';
                if ($errorCode === 'NOT_FOUND') {
                    $status = 404;
                }
            } elseif (str_contains($message, 'Panitia tidak ditugaskan')) {
                $status = 403;
                $errorCode = 'NOT_ASSIGNED';
            }

            return response()->json([
                'success' => false,
                'message' => $message,
                'error_code' => $errorCode,
            ], $status);
        }

        if ($exception instanceof InvalidArgumentException) {
            $message = $exception->getMessage();
            $isForbidden = str_contains($message, 'Hak')
                || str_contains($message, 'hanya')
                || str_contains($message, 'Petugas');

            return response()->json([
                'success' => false,
                'message' => $message,
                'error_code' => $isForbidden ? 'FORBIDDEN' : 'VALIDATION_ERROR',
            ], $isForbidden ? 403 : 422);
        }

        return response()->json([
            'success' => false,
            'message' => 'Terjadi kesalahan server.',
            'error_code' => 'SERVER_ERROR',
        ], 500);
    }
}
