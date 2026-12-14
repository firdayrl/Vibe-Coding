<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ConcurrencyDemoController;
use App\Http\Controllers\Api\EventCommitteeController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\RegistrationController;
use App\Http\Controllers\Api\TicketController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('login', [AuthController::class, 'login'])
            ->middleware('throttle:5,1');
        Route::post('logout', [AuthController::class, 'logout'])
            ->middleware('auth:sanctum');
    });

    Route::get('events', [EventController::class, 'index'])
        ->middleware('throttle:120,1');
    Route::get('events/{event}', [EventController::class, 'show'])
        ->middleware('throttle:120,1');

    Route::middleware(['auth:sanctum'])->group(function () {
        Route::post('events/{event}/registrations', [RegistrationController::class, 'store'])
            ->middleware(['role:mahasiswa', 'throttle:10,1']);

        Route::get('me/registrations', [RegistrationController::class, 'mine'])
            ->middleware(['role:mahasiswa', 'throttle:120,1']);

        Route::get('me/tickets/{ticket}', [TicketController::class, 'mine'])
            ->middleware(['role:mahasiswa', 'throttle:120,1']);

        Route::get('me/committees', [EventCommitteeController::class, 'mine'])
            ->middleware(['role:panitia', 'throttle:120,1']);

        Route::get('events/{event}/participants', [TicketController::class, 'participants'])
            ->middleware(['role:admin,panitia', 'throttle:120,1']);

        Route::post('events/{event}/check-ins/validate', [TicketController::class, 'validateCheckIn'])
            ->middleware(['role:admin,panitia', 'throttle:60,1']);

        Route::post('events/{event}/check-ins', [TicketController::class, 'checkIn'])
            ->withTrashed()
            ->middleware(['role:admin,panitia', 'throttle:60,1']);

        Route::middleware('role:admin')->group(function () {
            Route::post('admin/concurrency-demo', ConcurrencyDemoController::class)
                ->middleware('throttle:10,1');

            Route::post('events', [EventController::class, 'store']);
            Route::patch('events/{event}', [EventController::class, 'update']);
            Route::delete('events/{event}', [EventController::class, 'destroy']);

            Route::get('events/{event}/committees', [EventCommitteeController::class, 'index']);
            Route::post('events/{event}/committees', [EventCommitteeController::class, 'store']);
            Route::delete('events/{event}/committees/{userId}', [EventCommitteeController::class, 'destroy']);
        });
    });
});
