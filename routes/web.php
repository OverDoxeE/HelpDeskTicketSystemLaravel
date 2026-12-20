<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [AuthController::class, 'dashboard'])->name('dashboard');
    Route::view('/account', 'auth.account')->name('account');
    Route::put('/account/password', [AuthController::class, 'updatePassword'])->name('account.password');

    Route::middleware('role:USER')->group(function () {
        Route::get('/my-tickets', [TicketController::class, 'mine'])->name('tickets.mine');
        Route::get('/my-tickets/create', [TicketController::class, 'create'])->name('tickets.create');
        Route::post('/my-tickets', [TicketController::class, 'store'])->name('tickets.store');
    });

    Route::get('/tickets', [TicketController::class, 'index'])
        ->middleware('role:TECHNICIAN,ADMIN')->name('tickets.index');
    Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    Route::post('/tickets/{ticket}/comments', [CommentController::class, 'store'])->name('comments.store');
    Route::put('/tickets/{ticket}', [TicketController::class, 'update'])
        ->middleware('role:TECHNICIAN')->name('tickets.update');

    Route::middleware('role:ADMIN')->group(function () {
        Route::put('/tickets/{ticket}/priority', [TicketController::class, 'updatePriority'])->name('tickets.priority');
        Route::put('/tickets/{ticket}/assignment', [TicketController::class, 'assign'])->name('tickets.assign');
        Route::delete('/tickets/{ticket}', [TicketController::class, 'destroy'])->name('tickets.destroy');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });
});
