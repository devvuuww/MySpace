<?php

use App\Http\Controllers\Admin\SemesterController as AdminSemesterController;
use App\Http\Controllers\Admin\UserRoleController as AdminUserRoleController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\GA\AvailabilityController as GAAvailabilityController;
use App\Http\Controllers\GA\BannerReviewController as GABannerReviewController;
use App\Http\Controllers\GA\BookingReviewController as GABookingReviewController;
use App\Http\Controllers\GA\ConflictCompareController as GAConflictCompareController;
use App\Http\Controllers\GA\DashboardController as GADashboardController;
use App\Http\Controllers\GA\DecisionHistoryController as GADecisionHistoryController;
use App\Http\Controllers\GA\EquipmentController as GAEquipmentController;
use App\Http\Controllers\GA\FormTemplateController as GAFormTemplateController;
use App\Http\Controllers\GA\PenaltyController as GAPenaltyController;
use App\Http\Controllers\GA\RoomController as GARoomController;
use App\Http\Controllers\GA\VerificationController as GAVerificationController;
use App\Http\Controllers\Requester\BannerController;
use App\Http\Controllers\Requester\BlacklistController;
use App\Http\Controllers\Requester\BookingController;
use App\Http\Controllers\Requester\CheckInController;
use App\Http\Controllers\Requester\ProfileController;
use App\Http\Controllers\Requester\RoomController as RequesterRoomController;
use App\Http\Controllers\Requester\TemplateDownloadController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

// Public routes
Route::get('/', function (\Illuminate\Http\Request $request) {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    $user = auth()->user();

    if (! $user->is_active) {
        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('error', 'Your account has been deactivated. Please contact ITD.');
    }

    if ($user->role === User::GA_STAFF) {
        return redirect()->route('ga.dashboard');
    }

    if ($user->role === User::ITD_ADMIN) {
        return redirect()->route('admin.users.index');
    }

    if (! $user->is_profile_complete) {
        return redirect()->route('profile.complete');
    }

    $request->merge(['section' => 'home']);

    return app(RequesterRoomController::class)->index($request);
})->name('home');

Route::get('/login', [GoogleController::class, 'showLogin'])->name('login');
Route::get('/dev-login/{email}', [GoogleController::class, 'devLogin'])->where('email', '.*')->name('dev.login');

// Google Authentication
Route::get('/auth/google/redirect', [GoogleController::class, 'redirect'])->name('auth.google.redirect');
Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('auth.google.callback');
Route::post('/logout', [GoogleController::class, 'logout'])->name('logout');

// Authenticated Routes
Route::middleware(['auth', 'active'])->group(function () {

    // Room browsing routes (REQUESTER and GA_STAFF only; ITD_ADMIN gets 403)
    Route::middleware(['role:' . User::REQUESTER . ',' . User::GA_STAFF])->group(function () {
        Route::get('/rooms', [RequesterRoomController::class, 'index'])->name('rooms.index');
        Route::get('/rooms/{room}/calendar', [RequesterRoomController::class, 'calendar'])->name('rooms.calendar');
        Route::get('/rooms/{room}/day', [RequesterRoomController::class, 'day'])->name('rooms.day');
        Route::get('/rooms/{room}', [RequesterRoomController::class, 'show'])->name('rooms.show');
    });

    // Shared authenticated routes (any signed-in role)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/complete', [ProfileController::class, 'complete'])->name('profile.complete');
    Route::get('/documents/{document}/download', [\App\Http\Controllers\DocumentDownloadController::class, 'download'])->name('documents.download');
    Route::get('/bookings/{booking}/documents/{document}/download', [BookingController::class, 'downloadDocument'])->name('bookings.documents.download');
    Route::get('/banners/{banner}/documents/{document}/download', [BannerController::class, 'downloadDocument'])->name('banners.documents.download');
    Route::get('/templates/{template}/download', [TemplateDownloadController::class, 'download'])->name('templates.download');

    // Requester only routes
    Route::middleware(['role:' . User::REQUESTER])->group(function () {
        Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
        Route::post('/bookings/draft-documents', [BookingController::class, 'uploadDraftDocument'])->name('bookings.draft-documents.store');
        Route::get('/bookings/draft-documents/{room}/{docKey}', [BookingController::class, 'viewDraftDocument'])->name('bookings.draft-documents.show');
        Route::delete('/bookings/draft-documents/{room}/{docKey}', [BookingController::class, 'removeDraftDocument'])->name('bookings.draft-documents.destroy');
        Route::post('/bookings/validate-step', [BookingController::class, 'validateStep'])->name('bookings.validate-step');
        Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
        Route::post('/bookings/{booking}/documents/{document}/replace', [BookingController::class, 'replaceSubmittedDocument'])->name('bookings.documents.replace');
        Route::delete('/bookings/{booking}/documents/{document}', [BookingController::class, 'removeSubmittedDocument'])->name('bookings.documents.destroy');
        Route::get('/rooms/{room}/book', [BookingController::class, 'create'])->name('bookings.create');
        Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
        Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
        Route::get('/bookings/{booking}/setup', [BookingController::class, 'setup'])->name('bookings.setup');
        Route::post('/bookings/{booking}/setup', [BookingController::class, 'respondSetup'])->name('bookings.setup.store');

        Route::get('/banners', [BannerController::class, 'index'])->name('banners.index');
        Route::get('/banners/create', [BannerController::class, 'create'])->name('banners.create');
        Route::post('/banners/draft-documents', [BannerController::class, 'uploadDraftDocument'])->name('banners.draft-documents.store');
        Route::get('/banners/draft-documents/{docKey}', [BannerController::class, 'viewDraftDocument'])->name('banners.draft-documents.show');
        Route::delete('/banners/draft-documents/{docKey}', [BannerController::class, 'removeDraftDocument'])->name('banners.draft-documents.destroy');
        Route::post('/banners', [BannerController::class, 'store'])->name('banners.store');
        Route::get('/banners/{banner}', [BannerController::class, 'show'])->name('banners.show');
        Route::post('/banners/{banner}/documents/{document}/replace', [BannerController::class, 'replaceSubmittedDocument'])->name('banners.documents.replace');
        Route::delete('/banners/{banner}/documents/{document}', [BannerController::class, 'removeSubmittedDocument'])->name('banners.documents.destroy');

        Route::get('/blacklist-status', [BlacklistController::class, 'index'])->name('blacklist.index');

        Route::get('/check-in', [CheckInController::class, 'scan'])->name('checkin.scan');
        Route::post('/check-in', [CheckInController::class, 'store'])->name('checkin.store');
    });

    // GA Staff only routes
    Route::middleware(['role:' . User::GA_STAFF])->prefix('ga')->name('ga.')->group(function () {
        Route::get('/dashboard', [GADashboardController::class, 'index'])->name('dashboard');
        Route::get('/availability', [GAAvailabilityController::class, 'index'])->name('availability.index');
        Route::get('/availability/{room}', [GAAvailabilityController::class, 'show'])->name('availability.show');

        Route::get('/bookings/{booking}', [GABookingReviewController::class, 'show'])->name('bookings.review');
        Route::post('/bookings/{booking}/status', [GABookingReviewController::class, 'updateStatus'])->name('bookings.status');
        Route::post('/bookings/{booking}/propose-setup', [GABookingReviewController::class, 'proposeSetup'])->name('bookings.propose-setup');

        Route::get('/banners/{banner}', [GABannerReviewController::class, 'show'])->name('banners.review');
        Route::post('/banners/{banner}/status', [GABannerReviewController::class, 'updateStatus'])->name('banners.status');

        Route::get('/compare/{booking}', [GAConflictCompareController::class, 'compare'])->name('compare');

        Route::get('/verification', [GAVerificationController::class, 'index'])->name('verification.index');
        Route::post('/verification/{booking}', [GAVerificationController::class, 'verify'])->name('verification.verify');

        Route::get('/rooms', [GARoomController::class, 'index'])->name('rooms.index');
        Route::get('/rooms/create', [GARoomController::class, 'create'])->name('rooms.create');
        Route::post('/rooms', [GARoomController::class, 'store'])->name('rooms.store');
        Route::get('/rooms/{room}/edit', [GARoomController::class, 'edit'])->name('rooms.edit');
        Route::put('/rooms/{room}', [GARoomController::class, 'update'])->name('rooms.update');
        Route::post('/rooms/{room}/deactivate', [GARoomController::class, 'deactivate'])->name('rooms.deactivate');
        Route::get('/rooms/{room}/qr', [GARoomController::class, 'qr'])->name('rooms.qr');

        Route::get('/equipment', [GAEquipmentController::class, 'index'])->name('equipment.index');
        Route::get('/equipment/create', [GAEquipmentController::class, 'create'])->name('equipment.create');
        Route::post('/equipment', [GAEquipmentController::class, 'store'])->name('equipment.store');
        Route::get('/equipment/{item}/edit', [GAEquipmentController::class, 'edit'])->name('equipment.edit');
        Route::put('/equipment/{item}', [GAEquipmentController::class, 'update'])->name('equipment.update');
        Route::post('/equipment/{item}/deactivate', [GAEquipmentController::class, 'deactivate'])->name('equipment.deactivate');

        Route::get('/templates', [GAFormTemplateController::class, 'index'])->name('templates.index');
        Route::post('/templates', [GAFormTemplateController::class, 'store'])->name('templates.store');
        Route::put('/templates/{template}', [GAFormTemplateController::class, 'update'])->name('templates.update');

        Route::get('/penalties', [GAPenaltyController::class, 'index'])->name('penalties.index');
        Route::get('/decision-history', [GADecisionHistoryController::class, 'index'])->name('decision-history.index');
        Route::get('/decision-history/{request}', [GADecisionHistoryController::class, 'show'])->whereNumber('request')->name('decision-history.show');
    });

    // ITD Admin only routes
    Route::middleware(['role:' . User::ITD_ADMIN])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/users', [AdminUserRoleController::class, 'index'])->name('users.index');
        Route::put('/users/{user}/role', [AdminUserRoleController::class, 'updateRole'])->name('users.role');
        Route::patch('/users/{user}/deactivate', [AdminUserRoleController::class, 'deactivate'])->name('users.deactivate');
        Route::patch('/users/{user}/reactivate', [AdminUserRoleController::class, 'reactivate'])->name('users.reactivate');
        Route::delete('/users/{user}', [AdminUserRoleController::class, 'destroy'])->name('users.destroy');

        Route::get('/semesters', [AdminSemesterController::class, 'index'])->name('semesters.index');
        Route::post('/semesters', [AdminSemesterController::class, 'store'])->name('semesters.store');
        Route::put('/semesters/{semester}', [AdminSemesterController::class, 'update'])->name('semesters.update');
        Route::delete('/semesters/{semester}', [AdminSemesterController::class, 'destroy'])->name('semesters.destroy');
    });
});
