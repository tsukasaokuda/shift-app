<?php

use App\Models\Shift;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UnavailableDateController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\LineWebhookController;
use App\Http\Controllers\LineConnectController;

Route::post('/line/webhook', [LineWebhookController::class, 'handle']);


Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    $user = Auth::user();
    $today = Carbon::today();
    $startOfMonth = $today->copy()->startOfMonth();
    $endOfMonth = $today->copy()->endOfMonth();
    $nextShift = Shift::with('shiftSlot')
        ->where('user_id', $user->id)
        ->whereHas('shiftSlot', function ($query) use ($today) {
            $query
                ->whereDate('work_date', '>=', $today->toDateString())
                ->whereIn('status', ['published', 'locked']);
        })

        ->join('shift_slots', 'shifts.shift_slot_id', '=', 'shift_slots.id')
        ->orderBy('shift_slots.work_date')
        ->orderBy('shift_slots.shift_type')
        ->select('shifts.*')
        ->first();

    $monthlyShifts = Shift::with('shiftSlot')
        ->where('user_id', $user->id)
        ->whereHas('shiftSlot', function ($query) use ($startOfMonth, $endOfMonth) {
            $query
                ->whereBetween('work_date', [
                    $startOfMonth->toDateString(),
                    $endOfMonth->toDateString(),
                ])
                ->whereIn('status', ['published', 'locked']);
        })

        ->join('shift_slots', 'shifts.shift_slot_id', '=', 'shift_slots.id')
        ->orderBy('shift_slots.work_date')
        ->orderBy('shift_slots.shift_type')
        ->select('shifts.*')
        ->get();

    $monthlyShiftCount = $monthlyShifts->count();

    return view('dashboard', compact(
        'nextShift',
        'monthlyShifts',
        'monthlyShiftCount'
    ));
})->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

// ログインしている全スタッフが利用できるページ
Route::middleware('auth')->group(function () {
    Route::get('/unavailable', [UnavailableDateController::class, 'index']);
    Route::post('/unavailable', [UnavailableDateController::class, 'store']);
    Route::delete(
        '/unavailable/{unavailableDate}',
        [UnavailableDateController::class, 'destroy']
    )->name('unavailable.destroy');
    Route::get('/my-shifts', [ShiftController::class, 'myShifts']);
    Route::get('/line/connect', [LineConnectController::class, 'connect'])
        ->name('line.connect');
    Route::get('/line/callback', [LineConnectController::class, 'callback'])
        ->name('line.callback');
});


// 管理者だけが利用できるページ
Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/admin', [AdminController::class, 'index']);
    // スタッフ管理
    Route::get('/admin/users', [AdminUserController::class, 'index'])
        ->name('admin.users.index');
    Route::post('/admin/users', [AdminUserController::class, 'store'])
        ->name('admin.users.store');
    Route::delete('/admin/users/{user}', [AdminUserController::class, 'destroy'])
        ->name('admin.users.destroy');
    Route::patch('/admin/users/{user}', [AdminUserController::class, 'update'])
        ->name('admin.users.update');
    Route::delete('/admin/users/{user}/line', [AdminUserController::class, 'disconnectLine'])
        ->name('admin.users.line.disconnect');
    Route::post('/admin/generate-slots', [AdminController::class, 'generateSlots']);
    Route::post('/admin/generate-shifts', [AdminController::class, 'generateShifts']);
    Route::post('/admin/store-holiday-dates',[AdminController::class, 'storeHolidayDate']);
    Route::post('/admin/shifts/{shiftSlot}/assign',[AdminController::class, 'assignShift']);
    Route::post(
        '/admin/shift-slots/{shiftSlot}/required-count',
        [AdminController::class, 'updateRequiredStaffCount']
    );
    Route::delete(
        '/admin/shifts/{shift}',
        [AdminController::class, 'deleteShift']
    );
    Route::post('/admin/publish-shifts', [AdminController::class, 'publishShifts']);
    Route::post('/admin/resend-published-notification', [AdminController::class, 'resendPublishedNotification']);
    Route::post('/admin/lock-shifts', [AdminController::class, 'lockShifts']);
    Route::get(
        '/admin/shift-slots/{shiftSlot}/locked-edit',
        [AdminController::class, 'editLockedShift']
    )->name('admin.shifts.locked.edit');
    Route::patch(
        '/admin/shift-slots/{shiftSlot}/locked-edit',
        [AdminController::class, 'updateLockedShift']
    )->name('admin.shifts.locked.update');
    Route::post('/admin/shift-slots/{shiftSlot}/close', [AdminController::class, 'closeLockedShift'])->name('admin.shifts.locked.close');
    Route::post('/admin/store-holiday-dates/{storeHolidayDate}/reopen', [AdminController::class, 'reopenLockedShift'])->name('admin.shifts.locked.reopen');
    Route::post('/admin/regenerate-shifts', [AdminController::class, 'regenerateShifts']);
    Route::get('/admin/print-shifts', [AdminController::class, 'printShifts']);
    Route::post(
        '/admin/resolve-unavailable-conflicts',
        [AdminController::class, 'resolveUnavailableConflicts']
    );
    Route::post(
        '/admin/users/{user}/line-user-id',
        [AdminController::class, 'updateLineUserId']
    );
    Route::post(
        '/admin/users/{user}/test-line',
        [AdminController::class, 'sendTestLine']
    );
    Route::post(
        '/admin/send-tomorrow-reminders',
        [AdminController::class, 'sendTomorrowReminders']
    );
});

require __DIR__.'/auth.php';
