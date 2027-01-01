<?php

use App\Http\Controllers\AjkElectionController;
use App\Http\Controllers\Auth\OtpAuthController;
use App\Http\Controllers\BlockManagementController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MaintenanceTicketController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SuperadminRkatController;
use App\Http\Controllers\SuperadminWasaplaController;
use App\Http\Controllers\WasaplaWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::post('/webhooks/wasapla', [WasaplaWebhookController::class, 'handle'])
    ->name('webhooks.wasapla');

Route::middleware('guest')->group(function () {
    Route::get('/login', [OtpAuthController::class, 'showLogin'])->name('login');
    Route::post('/login/otp-request', [OtpAuthController::class, 'requestOtp'])->name('login.otp.request');
    Route::get('/login/verify', [OtpAuthController::class, 'showVerify'])->name('login.verify');
    Route::post('/login/verify', [OtpAuthController::class, 'verifyOtp'])->name('login.otp.verify');
    Route::post('/login/staff', [OtpAuthController::class, 'staffLogin'])->name('login.staff');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [OtpAuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('photo.fresh')
        ->name('dashboard');
    Route::post('/mode/switch', [DashboardController::class, 'switchMode'])->name('mode.switch');

    // Undian Khas Pemilihan AJK Blok J 2027
    Route::get('/polls', [AjkElectionController::class, 'index'])->name('polls.index');
    Route::get('/polls/vote', [AjkElectionController::class, 'voteForm'])->name('polls.vote');
    Route::post('/polls/vote', [AjkElectionController::class, 'submitVote'])->name('polls.vote.submit');
    Route::get('/polls/manage', [AjkElectionController::class, 'manage'])->name('polls.manage');
    Route::post('/polls/status', [AjkElectionController::class, 'toggleStatus'])->name('polls.status');
    Route::post('/polls/candidates', [AjkElectionController::class, 'addCandidate'])->name('polls.candidates.add');
    Route::delete('/polls/candidates/{candidate}', [AjkElectionController::class, 'removeCandidate'])->name('polls.candidates.remove');
    Route::post('/polls/positions', [AjkElectionController::class, 'addPosition'])->name('polls.positions.add');
    Route::delete('/polls/positions/{position}', [AjkElectionController::class, 'removePosition'])->name('polls.positions.remove');
    Route::post('/polls/positions/{position}/move', [AjkElectionController::class, 'movePosition'])->name('polls.positions.move');

    // Maintenance Tickets
    Route::get('/tickets', [MaintenanceTicketController::class, 'index'])->name('tickets.index');
    Route::post('/tickets', [MaintenanceTicketController::class, 'store'])->name('tickets.store');
    Route::get('/tickets/{ticket}', [MaintenanceTicketController::class, 'show'])->name('tickets.show');
    Route::get('/tickets/{ticket}/print', [MaintenanceTicketController::class, 'print'])->name('tickets.print');
    Route::get('/tickets/{ticket}/pdf', [MaintenanceTicketController::class, 'pdf'])->name('tickets.pdf');
    Route::post('/tickets/{ticket}/status', [MaintenanceTicketController::class, 'updateStatus'])->name('tickets.status');

    // Profile & Family Members
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/family', [ProfileController::class, 'storeFamily'])->name('profile.family.store');
    Route::post('/profile/family/{familyMember}/photo', [ProfileController::class, 'updateFamilyPhoto'])->name('profile.family.photo');
    Route::delete('/profile/family/{familyMember}', [ProfileController::class, 'destroyFamily'])->name('profile.family.destroy');

    // Block Management (Superadmin, Admin, Manager)
    Route::middleware('role:superadmin,admin,manager')->group(function () {
        Route::get('/blocks', [BlockManagementController::class, 'index'])->name('blocks.index');
        Route::get('/blocks/{block}', [BlockManagementController::class, 'show'])->name('blocks.show');
        Route::post('/blocks/{block}/import', [BlockManagementController::class, 'importExcel'])->name('blocks.import');
        Route::post('/units/{unit}/check-in', [BlockManagementController::class, 'checkIn'])->name('units.check-in');
        Route::post('/units/{unit}/check-out', [BlockManagementController::class, 'checkOut'])->name('units.check-out');
        Route::post('/blocks/{block}/committee-roles', [BlockManagementController::class, 'storeCommitteeRole'])->name('blocks.committee-roles.store');
        Route::post('/blocks/{block}/committees', [BlockManagementController::class, 'assignCommittee'])->name('blocks.committees.assign');
        Route::delete('/committees/{assignment}', [BlockManagementController::class, 'removeCommittee'])->name('blocks.committees.remove');

        // Block Manager management (Admin of same RKAT & Superadmin only)
        Route::middleware('role:superadmin,admin')->group(function () {
            Route::post('/blocks/{block}/managers', [BlockManagementController::class, 'assignManager'])->name('blocks.managers.assign');
            Route::post('/blocks/{block}/managers/create', [BlockManagementController::class, 'createManager'])->name('blocks.managers.create');
            Route::delete('/blocks/{block}/managers/{manager}', [BlockManagementController::class, 'removeManager'])->name('blocks.managers.remove');
        });
    });

    // Superadmin RKAT Management
    Route::middleware('role:superadmin')->group(function () {
        Route::get('/superadmin/rkats', [SuperadminRkatController::class, 'index'])->name('superadmin.rkats.index');
        Route::post('/superadmin/rkats', [SuperadminRkatController::class, 'store'])->name('superadmin.rkats.store');
        Route::post('/superadmin/rkats/{rkat}/toggle', [SuperadminRkatController::class, 'toggle'])->name('superadmin.rkats.toggle');
        Route::post('/superadmin/wasapla/check', [SuperadminWasaplaController::class, 'check'])
            ->middleware('throttle:20,1')
            ->name('superadmin.wasapla.check');
        Route::post('/superadmin/wasapla/test-send', [SuperadminWasaplaController::class, 'testSend'])
            ->middleware('throttle:10,1')
            ->name('superadmin.wasapla.test-send');
    });
});
