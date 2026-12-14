<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('landing');
})->name('landing');

Route::view('/login', 'auth.login')->name('login');
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1');
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth:sanctum');
Route::view('/register', 'auth.register')->name('register');
Route::view('/dashboard', 'dashboard')->name('dashboard');
Route::view('/admin', 'dashboards.admin')
    ->middleware(['auth', 'role:admin'])
    ->name('admin.dashboard');
Route::view('/panitia', 'dashboards.panitia')
    ->middleware(['auth', 'role:panitia'])
    ->name('panitia.dashboard');
Route::view('/events', 'events.index')->name('events.index');
Route::get('/events/{id}', fn (int $id) => view('events.show', ['eventId' => $id]))
    ->whereNumber('id')
    ->name('events.show');
Route::get('/tickets/{id}', fn (int $id) => view('tickets.show', ['ticketId' => $id]))
    ->whereNumber('id')
    ->name('tickets.show');
Route::view('/check-in', 'check-in')->name('check-in');
