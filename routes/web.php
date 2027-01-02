<?php

use App\Http\Controllers\AjkElectionController;
use App\Http\Controllers\Auth\OtpAuthController;
use App\Http\Controllers\BlockManagementController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\HandoverController;
use App\Http\Controllers\MaintenanceTicketController;
use App\Http\Controllers\ManagerController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SecurityLogController;
use App\Http\Controllers\SetiausahaController;
use App\Http\Controllers\SuperadminGeminiController;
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
    Route::post('/login/staff', [OtpAuthController::class, 'requestStaffOtp'])->name('login.staff');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [OtpAuthController::class, 'logout'])->name('logout');

    // Profile & Family Members (sentiasa dibuka untuk selfie / pembaharuan gambar 6 bulan)
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/family', [ProfileController::class, 'storeFamily'])->name('profile.family.store');
    Route::post('/profile/family/{familyMember}/photo', [ProfileController::class, 'updateFamilyPhoto'])->name('profile.family.photo');
    Route::delete('/profile/family/{familyMember}', [ProfileController::class, 'destroyFamily'])->name('profile.family.destroy');

    // Semua fungsi sistem wajib melepasi semakan gambar profil & keluarga terkini (sah 6 bulan)
    Route::middleware('photo.fresh')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('/mode/switch', [DashboardController::class, 'switchMode'])->name('mode.switch');

        // Senarai Undian & Undian Pemilihan AJK
        Route::get('/polls', [AjkElectionController::class, 'index'])->name('polls.index');
        Route::get('/polls/vote', [AjkElectionController::class, 'legacyVoteRedirect']);
        Route::get('/polls/manage', [AjkElectionController::class, 'legacyManageRedirect']);
        Route::get('/polls/{election}', [AjkElectionController::class, 'show'])->whereNumber('election')->name('polls.show');
        Route::get('/polls/{election}/vote', [AjkElectionController::class, 'voteForm'])->whereNumber('election')->name('polls.vote');
        Route::post('/polls/{election}/vote', [AjkElectionController::class, 'submitVote'])->whereNumber('election')->name('polls.vote.submit');
        Route::get('/polls/{election}/manage', [AjkElectionController::class, 'manage'])->whereNumber('election')->name('polls.manage');
        Route::post('/polls/{election}/status', [AjkElectionController::class, 'toggleStatus'])->whereNumber('election')->name('polls.status');
        Route::post('/polls/{election}/candidates', [AjkElectionController::class, 'addCandidate'])->whereNumber('election')->name('polls.candidates.add');
        Route::delete('/polls/candidates/{candidate}', [AjkElectionController::class, 'removeCandidate'])->name('polls.candidates.remove');
        Route::post('/polls/{election}/positions', [AjkElectionController::class, 'addPosition'])->whereNumber('election')->name('polls.positions.add');
        Route::delete('/polls/positions/{position}', [AjkElectionController::class, 'removePosition'])->name('polls.positions.remove');
        Route::post('/polls/positions/{position}/move', [AjkElectionController::class, 'movePosition'])->name('polls.positions.move');

        // Kewangan Blok (Bendahari Blok & Pengurusan)
        Route::get('/kewangan', [FinanceController::class, 'index'])->name('finance.index');
        Route::post('/kewangan/ledger', [FinanceController::class, 'storeEntry'])->name('finance.entries.store');
        Route::delete('/kewangan/ledger/{entry}', [FinanceController::class, 'destroyEntry'])->name('finance.entries.destroy');
        Route::get('/kewangan/ledger/{entry}/receipt', [FinanceController::class, 'downloadReceipt'])->name('finance.entries.receipt');
        Route::post('/kewangan/kutipan', [FinanceController::class, 'storeCollection'])->name('finance.collections.store');
        Route::post('/kewangan/kutipan/{collection}/toggle', [FinanceController::class, 'toggleCollection'])->name('finance.collections.toggle');
        Route::get('/kewangan/kutipan/{collection}', [FinanceController::class, 'showCollection'])->name('finance.collections.show');
        Route::post('/kewangan/kutipan/{collection}/pay/{unit}', [FinanceController::class, 'recordPayment'])->name('finance.payments.store');
        Route::delete('/kewangan/bayaran/{payment}', [FinanceController::class, 'destroyPayment'])->name('finance.payments.destroy');

        // Setiausaha Blok (Setiausaha / Penolong Setiausaha & Pengurusan)
        Route::get('/setiausaha', [SetiausahaController::class, 'index'])->name('setiausaha.index');
        Route::post('/setiausaha/penghuni/{resident}', [SetiausahaController::class, 'updateResident'])->name('setiausaha.residents.update');
        Route::post('/setiausaha/undian', [SetiausahaController::class, 'storeElection'])->name('setiausaha.elections.store');

        // Serah Menyerah Jawatan (Hanya Ketua Blok sebenar)
        Route::get('/ketua-blok/serah-tugas', [HandoverController::class, 'index'])->name('handover.index');
        Route::post('/ketua-blok/serah-tugas/{election}', [HandoverController::class, 'execute'])->name('handover.execute');

        // Maintenance Tickets
        Route::get('/tickets', [MaintenanceTicketController::class, 'index'])->name('tickets.index');
        Route::post('/tickets', [MaintenanceTicketController::class, 'store'])->name('tickets.store');
        Route::get('/tickets/{ticket}', [MaintenanceTicketController::class, 'show'])->name('tickets.show');
        Route::get('/tickets/{ticket}/print', [MaintenanceTicketController::class, 'print'])->name('tickets.print');
        Route::get('/tickets/{ticket}/pdf', [MaintenanceTicketController::class, 'pdf'])->name('tickets.pdf');
        Route::post('/tickets/{ticket}/status', [MaintenanceTicketController::class, 'updateStatus'])->name('tickets.status');

        // Block Management (Superadmin, Admin, Manager)
        Route::middleware('role:superadmin,admin,manager')->group(function () {
            Route::get('/pengurusan/rumah', [ManagerController::class, 'houses'])->name('manager.houses');
            Route::get('/pengurusan/penghuni', [ManagerController::class, 'residents'])->name('manager.residents');
            Route::post('/pengurusan/penghuni/{resident}/committee', [ManagerController::class, 'changeResidentCommittee'])->name('manager.residents.committee');
            Route::post('/units/{unit}/dates', [ManagerController::class, 'updateUnitDates'])->name('units.dates.update');
            Route::get('/committees/{assignment}/letter', [ManagerController::class, 'downloadCommitteeLetter'])->name('committees.letter');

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

        // Log Keselamatan & Audit Login (Superadmin & Admin sahaja)
        Route::middleware('role:superadmin,admin')->group(function () {
            Route::get('/security-logs', [SecurityLogController::class, 'index'])->name('security.logs.index');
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
            Route::post('/superadmin/gemini/check', [SuperadminGeminiController::class, 'check'])
                ->middleware('throttle:20,1')
                ->name('superadmin.gemini.check');
            Route::post('/superadmin/gemini/test-photo', [SuperadminGeminiController::class, 'testPhoto'])
                ->middleware('throttle:10,1')
                ->name('superadmin.gemini.test-photo');
        });
    });
});
