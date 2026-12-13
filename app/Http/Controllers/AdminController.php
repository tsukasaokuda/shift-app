<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\StoreHolidayDate;
use App\Models\Shift;
use App\Models\ShiftSlot;
use App\Models\User;
use App\Models\UnavailableDate;
use App\Models\UnavailableWeekday;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use App\Models\ShiftChangeLog;


class AdminController extends Controller
{
    public function index(Request $request)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403);
        }

        $targetMonth = $request->input(
            'month',
            Carbon::today()->addMonthNoOverflow()->format('Y-m')
        );
        $startOfMonth = Carbon::parse($targetMonth . '-01')->startOfMonth();
        $endOfMonth = Carbon::parse($targetMonth . '-01')->endOfMonth();
        /*
        * 表示月の日付指定休業
        */
        $storeHolidayDates = StoreHolidayDate::whereBetween('holiday_date', [
                $startOfMonth->toDateString(),
                $endOfMonth->toDateString(),
            ])
            ->orderBy('holiday_date')
            ->orderBy('shift_type')
            ->get();

        /*
        * 月間休業設定の一覧表示用
        */
        $holidayCalendarDays = collect();
        $currentHolidayDate = $startOfMonth->copy();
        while ($currentHolidayDate->lte($endOfMonth)) {
            $holidayCalendarDays->push($currentHolidayDate->copy());
            $currentHolidayDate->addDay();
        }
        $shiftSlots = ShiftSlot::with(['shifts.user'])
            ->whereBetween('work_date', [
                $startOfMonth->toDateString(),
                $endOfMonth->toDateString(),
            ])
            ->orderBy('work_date')
            ->orderBy('shift_type')
            ->get()
            ->groupBy('work_date');

            // 休業日変更の確認用に全勤務枠を保持
            $allShiftSlots = $shiftSlots;
            // 対象月の公開状態を判定
            $monthStatuses = $allShiftSlots
                ->flatten(1)
                ->pluck('status')
                ->unique()
                ->values();

            if ($monthStatuses->isEmpty()) {
                $monthStatus = 'empty';
            } elseif ($monthStatuses->count() === 1) {
                $monthStatus = $monthStatuses->first();
            } elseif ($monthStatuses->contains('locked')) {
                $monthStatus = 'inconsistent';
            } else {
                $monthStatus = 'mixed';
            }

        $staffUsers = User::where('role', 'staff')
                    ->orderBy('id')
                    ->get();
        $showOnlyShortage = $request->boolean('shortage');
        $users = User::with(['unavailableDates' => function ($query) use ($startOfMonth, $endOfMonth) {
            $query
                ->whereBetween('date', [
                    $startOfMonth->toDateString(),
                    $endOfMonth->toDateString(),
                ])
                ->orderBy('date');
        }])->get();

        if ($showOnlyShortage) {
            $shiftSlots = $shiftSlots->filter(function ($slots) {
                return $slots->contains(function ($slot) {
                    return $slot->shifts->count() < $slot->required_staff_count;
                });
            });
        }

            return view(
                'admin.index',
                compact(
                    'users',
                    'shiftSlots',
                    'allShiftSlots',
                    'monthStatus',
                    'staffUsers',
                    'targetMonth',
                    'showOnlyShortage',
                    'storeHolidayDates',
                    'holidayCalendarDays'
                )
            );
        }

    public function generateSlots(Request $request)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403);
        }

        $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $targetMonth = $request->input('month')
            ?? Carbon::today()->addMonthNoOverflow()->format('Y-m');

        $startDate = Carbon::parse($targetMonth . '-01')->startOfMonth();
        $endDate = Carbon::parse($targetMonth . '-01')->endOfMonth();

        $dateRange = [
            $startDate->toDateString(),
            $endDate->toDateString(),
        ];

        // 対象月の勤務枠の状態を取得
        $statuses = ShiftSlot::whereBetween('work_date', $dateRange)
            ->distinct()
            ->pluck('status');

        // 正式確定済みの場合は通常の勤務枠生成を禁止
        if ($statuses->contains('locked')) {
            return redirect('/admin?month=' . $targetMonth)
                ->with(
                    'error',
                    '正式確定済みの月には通常の勤務枠生成を行えません。'
                );
        }

        // 仮公開済みの場合は新規勤務枠も仮公開にする
        $newSlotStatus = $statuses->contains('published')
            ? 'published'
            : 'draft';

        \Illuminate\Support\Facades\DB::transaction(function () use (
            $startDate,
            $endDate,
            $newSlotStatus
        ) {

            $currentDate = $startDate->copy();

            while ($currentDate <= $endDate) {

                $weekday = $currentDate->dayOfWeek;

                $this->createShiftSlotIfNotHoliday(
                    $currentDate,
                    $weekday,
                    'lunch',
                    '11:00:00',
                    '15:30:00',
                    $newSlotStatus
                );

                $this->createShiftSlotIfNotHoliday(
                    $currentDate,
                    $weekday,
                    'dinner',
                    '17:00:00',
                    '22:00:00',
                    $newSlotStatus
                );

                $currentDate->addDay();
            }
        });

        return redirect('/admin?month=' . $targetMonth)
            ->with(
                'success',
                $targetMonth . ' の勤務枠を生成しました。'
            );
    }

    private function createShiftSlotIfNotHoliday(
        $date,
        $weekday,
        $shiftType,
        $startTime,
        $endTime,
        $status = 'draft'
    ) {
        $isDateHoliday = StoreHolidayDate::where(
                'holiday_date',
                $date->toDateString()
            )
            ->where('shift_type', $shiftType)
            ->exists();

        if ($isDateHoliday) {
            return;
        }

        ShiftSlot::firstOrCreate([
            'work_date' => $date->toDateString(),
            'shift_type' => $shiftType,
        ], [
            'start_time' => $startTime,
            'end_time' => $endTime,
            'required_staff_count' => 1,
            'status' => $status,
        ]);
    }

    public function generateShifts(Request $request)
        {
            if (Auth::user()->role !== 'admin') {
                abort(403);
            }

            $targetMonth = $request->input(
                'month',
                Carbon::today()->addMonthNoOverflow()->format('Y-m')
            );

            $this->autoAssignShifts($targetMonth);

            return redirect('/admin?month=' . $targetMonth)
                ->with('success', $targetMonth . ' のシフトを自動生成しました。');
    }

    public function assignShift(Request $request, ShiftSlot $shiftSlot)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403);
        }

        $request->validate([
            'user_id' => ['required', 'exists:users,id'],
        ]);

        $slotId = $shiftSlot->id;

        $message = \Illuminate\Support\Facades\DB::transaction(
            function () use ($request, $slotId) {

                // 最新の勤務枠をロックして取得
                $currentSlot = ShiftSlot::whereKey($slotId)
                    ->lockForUpdate()
                    ->first();

                // 勤務枠が削除されていないか確認
                if (!$currentSlot) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'user_id' => '勤務枠が削除されています。画面を再読み込みしてください。',
                    ]);
                }

                // 正式確定済みの勤務枠を保護
                if ($currentSlot->status === 'locked') {
                    abort(403, '確定済みのシフトは編集できません。');
                }

                // 最新の割当人数を確認
                if (
                    $currentSlot->shifts()->count()
                    >= $currentSlot->required_staff_count
                ) {
                    return '必要人数はすでに満たされています。';
                }

                // スタッフを割り当てる
                Shift::firstOrCreate([
                    'shift_slot_id' => $currentSlot->id,
                    'user_id' => $request->user_id,
                ]);

                return 'スタッフを追加しました。';
            }
        );

        return redirect()
            ->back()
            ->withFragment('shift-slot-' . $slotId)
            ->with('success', $message);
    }

    public function updateRequiredStaffCount(Request $request, ShiftSlot $shiftSlot)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403);
        }

        $validated = $request->validate([
            'required_staff_count' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        $slotId = $shiftSlot->id;
        $newRequiredCount = (int) $validated['required_staff_count'];

        $result = DB::transaction(function () use ($slotId, $newRequiredCount) {

            $currentSlot = ShiftSlot::whereKey($slotId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($currentSlot->status === 'locked') {
                abort(403, '確定済みのシフトは編集できません。');
            }

            $assignedCount = Shift::where('shift_slot_id', $slotId)->count();

            if ($newRequiredCount < $assignedCount) {
                return [
                    'success' => false,
                    'message' => "現在{$assignedCount}人のスタッフが割り当てられています。必要人数を{$newRequiredCount}人に変更するには、先にスタッフの割当を解除してください。",
                ];
            }

            $currentSlot->update([
                'required_staff_count' => $newRequiredCount,
            ]);

            return [
                'success' => true,
                'message' => '必要人数を更新しました。',
            ];
        });

        return redirect()
            ->back()
            ->withFragment('shift-slot-' . $slotId)
            ->with(
                $result['success'] ? 'success' : 'error',
                $result['message']
            );
    }

    public function deleteShift(Shift $shift)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403);
        }

        if ($shift->shiftSlot->status === 'locked') {

        abort(403, '確定済みのシフトは編集できません。');

        }

        $shiftSlotId = $shift->shift_slot_id;

        $shift->delete();

        return redirect()
            ->back()
            ->withFragment('shift-slot-' . $shiftSlotId)
            ->with('success', '割当を削除しました。');
    }

    public function publishShifts(Request $request)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403);
        }

        $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $targetMonth = $request->input('month')
            ?? Carbon::today()->addMonthNoOverflow()->format('Y-m');

        $startOfMonth = Carbon::parse($targetMonth . '-01')->startOfMonth();
        $endOfMonth = Carbon::parse($targetMonth . '-01')->endOfMonth();

        $dateRange = [
            $startOfMonth->toDateString(),
            $endOfMonth->toDateString(),
        ];

        // 対象月のシフト枠を取得
        $slots = ShiftSlot::whereBetween('work_date', $dateRange)->get();

        // シフト枠が存在しない場合
        if ($slots->isEmpty()) {
            return redirect('/admin?month=' . $targetMonth)
                ->with('error', '仮公開するシフトがありません。');
        }

        // 正式確定済みの場合は仮公開を禁止
        if ($slots->contains('status', 'locked')) {
            return redirect('/admin?month=' . $targetMonth)
                ->with('error', '正式確定済みのシフトは仮公開できません。');
        }

        // すでに仮公開されているか確認
        $alreadyPublished = $slots->contains('status', 'published');

        // 下書き状態のシフトだけ仮公開する
        ShiftSlot::whereBetween('work_date', $dateRange)
            ->where('status', 'draft')
            ->update([
                'status' => 'published',
            ]);

        // 初回の仮公開時のみLINE通知
        if (!$alreadyPublished) {

            $users = User::where('role', 'staff')
                ->whereNotNull('line_user_id')
                ->where('line_user_id', '!=', '')
                ->get();

            $monthLabel = $startOfMonth->format('Y年n月');

            // 対象月の前月を取得
            $previousMonth = $startOfMonth->copy()->subMonthNoOverflow();

            $confirmationDeadline = $previousMonth->copy()->day(27);
            $scheduledLockDate = $previousMonth->copy()->day(28);

            $today = Carbon::today();

            if ($today->lte($confirmationDeadline)) {

                $scheduleMessage =
                    "【今後のスケジュール】\n" .
                    "・" . $confirmationDeadline->format('n月j日') . "まで：シフト案の確認\n" .
                    "・" . $scheduledLockDate->format('n月j日') . "：シフト正式確定予定\n\n";

            } elseif ($today->eq($scheduledLockDate)) {

                $scheduleMessage =
                    "【今後のスケジュール】\n" .
                    "・できるだけ早めに勤務予定をご確認ください。\n" .
                    "・本日、正式確定予定です。\n\n";

            } else {

                $scheduleMessage =
                    "通常の確認期限を過ぎているため、できるだけ早めに勤務予定をご確認ください。\n" .
                    "確認・調整後に正式確定します。\n\n";

            }
            $message =
                "📝 {$monthLabel}のシフト案が公開されました！\n\n" .
                "お疲れ様です！\n\n" .
                "シフト案を作成したので、勤務予定の確認をお願いします。\n\n" .
                $scheduleMessage .
                "都合の悪い日がある場合は、出勤不可日を更新したうえで、連絡ください！\n\n" .
                "※現時点ではまだ正式確定していません。\n\n" .
                "▼ シフト案の確認はこちら\n" .
                "https://shift-staff.uwokame.com";

            $successCount = 0;
            $failureCount = 0;

            foreach ($users as $user) {

                try {

                    $sent = $this->sendLineMessage(
                        $user->line_user_id,
                        $message
                    );

                    if ($sent) {
                        $successCount++;
                    } else {
                        $failureCount++;
                    }

                } catch (\Exception $e) {

                    $failureCount++;

                    \Illuminate\Support\Facades\Log::warning(
                        '仮公開時のLINE送信に失敗しました。',
                        [
                            'user_id' => $user->id,
                            'month' => $targetMonth,
                        ]
                    );

                }
            }

            if ($users->isEmpty()) {

                return redirect('/admin?month=' . $targetMonth)
                    ->with(
                        'success',
                        $targetMonth . ' のシフトを仮公開しました。LINE連携済みのスタッフがいないため、通知は送信していません。'
                    );

            }

            $resultMessage =
                $targetMonth . ' のシフトを仮公開しました。' .
                ' LINE送信成功：' . $successCount . '件' .
                ' ／ 送信失敗：' . $failureCount . '件';

            if ($failureCount > 0) {

                $resultMessage .=
                    '。シフトは仮公開されています。LINE連携状況などを確認してください。';

            }

            return redirect('/admin?month=' . $targetMonth)
                ->with(
                    $failureCount > 0 ? 'error' : 'success',
                    $resultMessage
                );
        }

        return redirect('/admin?month=' . $targetMonth)
            ->with(
                'success',
                $alreadyPublished
                    ? $targetMonth . ' のシフト案を更新しました。LINEの再通知は行っていません。'
                    : $targetMonth . ' のシフトを仮公開しました。'
            );
    }

    public function resendPublishedNotification(Request $request)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403);
        }

        $request->validate([
            'month' => ['required', 'date_format:Y-m'],
        ]);

        $targetMonth = $request->input('month');

        $startOfMonth = Carbon::parse($targetMonth . '-01')->startOfMonth();
        $endOfMonth = Carbon::parse($targetMonth . '-01')->endOfMonth();

        $dateRange = [
            $startOfMonth->toDateString(),
            $endOfMonth->toDateString(),
        ];

        // 対象月の勤務枠を取得
        $slots = ShiftSlot::whereBetween('work_date', $dateRange)->get();

        // 勤務枠が存在しない場合
        if ($slots->isEmpty()) {
            return redirect('/admin?month=' . $targetMonth)
                ->with('error', '対象月のシフトが存在しません。');
        }

        // すべての勤務枠が仮公開状態であることを確認
        if ($slots->contains(function ($slot) {
            return $slot->status !== 'published';
        })) {
            return redirect('/admin?month=' . $targetMonth)
                ->with('error', '再確認依頼は仮公開中の月にのみ送信できます。');
        }

        // LINE連携済みのスタッフを取得
        $users = User::where('role', 'staff')
            ->whereNotNull('line_user_id')
            ->where('line_user_id', '!=', '')
            ->get();

        if ($users->isEmpty()) {
            return redirect('/admin?month=' . $targetMonth)
                ->with('error', 'LINE連携済みのスタッフがいません。');
        }

        $monthLabel = $startOfMonth->format('Y年n月');

        $message =
            "🔄 {$monthLabel}のシフト案が更新されました。\n\n" .
            "お疲れ様です！\n\n" .
            "シフト案の調整を行いましたので、最新の勤務予定を再度ご確認ください。\n\n" .
            "※現時点ではまだ正式確定していません。\n\n" .
            "▼ 最新のシフト案はこちら\n" .
            "https://shift-staff.uwokame.com";

        // 送信結果を集計
        $successCount = 0;
        $failureCount = 0;

        foreach ($users as $user) {
            try {
                $sent = $this->sendLineMessage(
                    $user->line_user_id,
                    $message
                );

                if ($sent) {
                    $successCount++;
                } else {
                    $failureCount++;
                }
            } catch (\Exception $e) {
                $failureCount++;

                \Illuminate\Support\Facades\Log::warning(
                    'シフト再確認依頼のLINE送信に失敗しました。',
                    [
                        'user_id' => $user->id,
                        'month' => $targetMonth,
                    ]
                );
            }
        }

        $resultMessage =
            $targetMonth . ' のLINE再確認依頼：' .
            '送信成功 ' . $successCount . '件 ／ ' .
            '送信失敗 ' . $failureCount . '件';

        return redirect('/admin?month=' . $targetMonth)
            ->with(
                $failureCount > 0 ? 'error' : 'success',
                $resultMessage
            );
    }


    public function lockShifts(Request $request)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403);
        }

        $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $targetMonth = $request->input('month')
            ?? Carbon::today()->addMonthNoOverflow()->format('Y-m');
        $startOfMonth = Carbon::parse($targetMonth . '-01')->startOfMonth();
        $endOfMonth = Carbon::parse($targetMonth . '-01')->endOfMonth();

        $dateRange = [
            $startOfMonth->toDateString(),
            $endOfMonth->toDateString(),
        ];

        $slots = ShiftSlot::whereBetween('work_date', $dateRange)->get();

        // シフト枠が存在しない場合
        if ($slots->isEmpty()) {
            return redirect('/admin?month=' . $targetMonth)
                ->with('error', '確定するシフトがありません。');
        }

        // すでに正式確定済みの場合
        if ($slots->every(fn ($slot) => $slot->status === 'locked')) {
            return redirect('/admin?month=' . $targetMonth)
                ->with('success', 'すでに正式確定済みです。LINEの再通知は行っていません。');
        }

        // 正式確定と他の状態が混在している場合
        if ($slots->contains('status', 'locked')) {
            return redirect('/admin?month=' . $targetMonth)
                ->with('error', '正式確定済みの勤務枠と他の状態が混在しています。公開状態を確認してください。');
        }

        // すべて仮公開されていなければ正式確定しない
        if (!$slots->every(fn ($slot) => $slot->status === 'published')) {
            return redirect('/admin?month=' . $targetMonth)
                ->with('error', '正式確定する前にすべてのシフトを仮公開してください。');
        }

        // 仮公開済みのシフトを正式確定
        $updatedCount = ShiftSlot::whereBetween('work_date', $dateRange)
            ->where('status', 'published')
            ->update([
                'status' => 'locked',
            ]);

        // 更新対象がなければ通知しない
        if ($updatedCount === 0) {
            return redirect('/admin?month=' . $targetMonth)
                ->with('error', '確定対象のシフトがありません。');
        }

        // 正式確定済みの勤務予定を取得
        $shifts = Shift::with('shiftSlot')
            ->whereHas('shiftSlot', function ($query) use ($dateRange) {
                $query->whereBetween('work_date', $dateRange)
                    ->where('status', 'locked');
            })
            ->get()
            ->groupBy('user_id');

        // LINE連携済みスタッフを取得
        $users = User::where('role', 'staff')
            ->whereNotNull('line_user_id')
            ->where('line_user_id', '!=', '')
            ->get();

        // LINE送信結果の集計
        $successCount = 0;
        $failureCount = 0;

        $weekdays = ['日', '月', '火', '水', '木', '金', '土'];

        $monthLabel = $startOfMonth->format('Y年n月');

        foreach ($users as $user) {

            $userShifts = $shifts->get($user->id, collect());

            $message =
                "✅ {$monthLabel}のシフトが正式確定しました。\n\n" .
                "お疲れ様です！\n\n" .
                "以下が正式な勤務予定です。\n\n" .
                "【勤務予定】\n";

            if ($userShifts->isEmpty()) {

                $message .= "{$monthLabel}の勤務予定はありません。\n";

            } else {

                $sortedShifts = $userShifts->sortBy(function ($shift) {

                    $date = Carbon::parse(
                        $shift->shiftSlot->work_date
                    )->format('Y-m-d');

                    $typeOrder = $shift->shiftSlot->shift_type === 'lunch'
                        ? 1
                        : 2;

                    return $date . '-' . $typeOrder;
                });

                foreach ($sortedShifts as $shift) {

                    $date = Carbon::parse(
                        $shift->shiftSlot->work_date
                    );

                    $type = $shift->shiftSlot->shift_type === 'lunch'
                        ? 'ランチ'
                        : '夜営業';

                    $message .=
                        $date->format('n/j') .
                        '（' .
                        $weekdays[$date->dayOfWeek] .
                        '） ' .
                        $type .
                        "\n";
                }

                $message .=
                    "\n合計：" .
                    $userShifts->count() .
                    "勤務枠\n";
            }

            $message .=
                "\nよろしくお願いします。\n\n" .
                "※確定後に変更が生じた場合は、個別にお知らせします。\n" .
                "最新の勤務予定はシフト管理画面をご確認ください。\n\n" .
                "▼ 最新のシフト確認はこちら\n" .
                "https://shift-staff.uwokame.com";

            try {

                $sent = $this->sendLineMessage(
                    $user->line_user_id,
                    $message
                );

                if ($sent) {
                    $successCount++;
                } else {
                    $failureCount++;
                }

            } catch (\Exception $e) {

                $failureCount++;

                \Illuminate\Support\Facades\Log::warning(
                    '正式確定時のLINE送信に失敗しました。',
                    [
                        'user_id' => $user->id,
                        'month' => $targetMonth,
                    ]
                );

            }
        }

        if ($users->isEmpty()) {

            return redirect('/admin?month=' . $targetMonth)
                ->with(
                    'success',
                    $targetMonth . ' のシフトを正式確定しました。LINE連携済みのスタッフがいないため、通知は送信していません。'
                );

        }

        $resultMessage =
            $targetMonth . ' のシフトを正式確定しました。' .
            ' LINE送信成功：' . $successCount . '件' .
            ' ／ 送信失敗：' . $failureCount . '件';

        if ($failureCount > 0) {

            $resultMessage .=
                '。シフトは正式確定されています。通知できなかったスタッフには別途勤務予定をお知らせください。';

        }

        return redirect('/admin?month=' . $targetMonth)
            ->with(
                $failureCount > 0 ? 'error' : 'success',
                $resultMessage
            );
    }

    private function getUnavailableUserIdsForSlot(ShiftSlot $shiftSlot): array
    {
        $workDate = Carbon::parse($shiftSlot->work_date);
        $weekday = $workDate->dayOfWeek;

        // 日付指定の出勤不可スタッフ
        $unavailableDateUserIds = UnavailableDate::where(
            'date', $workDate->toDateString()
        )
            ->where('shift_type', $shiftSlot->shift_type)
            ->pluck('user_id');

        // 曜日指定の出勤不可スタッフ
        $unavailableWeekdayUserIds = UnavailableWeekday::where(
            'weekday', $weekday
        )
            ->where('shift_type', $shiftSlot->shift_type)
            ->pluck('user_id');

        // 両方の出勤不可情報を統合
        return $unavailableDateUserIds
            ->merge($unavailableWeekdayUserIds)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    public function editLockedShift(ShiftSlot $shiftSlot)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403);
        }

        if ($shiftSlot->status !== 'locked') {
            abort(403, '正式確定済みのシフトのみ個別変更できます。');
        }

        $shiftSlot->load('shifts.user');

        $staff = User::where('role', 'staff')
            ->orderBy('id')
            ->get();

        $assignedUserIds = $shiftSlot->shifts
            ->pluck('user_id')
            ->toArray();

        $unavailableUserIds = $this->getUnavailableUserIdsForSlot($shiftSlot);

        $targetMonth = Carbon::parse($shiftSlot->work_date)
            ->format('Y-m');

        return view('admin.locked-edit', compact(
            'shiftSlot',
            'staff',
            'assignedUserIds',
            'targetMonth',
            'unavailableUserIds'
        ));
    }


    public function closeLockedShift(Request $request, ShiftSlot $shiftSlot)
    {
        // 管理者権限の確認
        if (Auth::user()->role !== 'admin') {
            abort(403);
        }

        // 正式確定済みの勤務枠のみ操作可能
        if ($shiftSlot->status !== 'locked') {
            abort(403, '正式確定済みの勤務枠のみ臨時休業に変更できます。');
        }

        // 入力内容の検証
        $validated = $request->validate([
            'original_required_staff_count' => ['required', 'integer', 'min:1', 'max:20'],
            'original_user_ids' => ['required', 'string', 'json'],
            'reason' => ['nullable', 'string', 'max:500'],
            'notify_line' => ['required', 'boolean'],
        ]);

        $originalRequiredCount = (int) $validated['original_required_staff_count'];
        $originalUserIds = json_decode($validated['original_user_ids']);

        if (
            !is_array($originalUserIds) ||
            collect($originalUserIds)->contains(fn ($id) => !is_int($id) || $id < 1)
        ) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'original_user_ids' => '変更前のスタッフ情報が不正です。',
            ]);
        }

        $originalUserIds = collect($originalUserIds)
            ->sort()
            ->values()
            ->all();

        $reason = $validated['reason'] ?? null;
        $notifyLine = $request->boolean('notify_line');

        $workDate = Carbon::parse($shiftSlot->work_date);
        $targetMonth = $workDate->format('Y-m');

        $monthStart = $workDate->copy()->startOfMonth()->toDateString();
        $monthEnd = $workDate->copy()->endOfMonth()->toDateString();

        // DBの更新処理
        $result = \Illuminate\Support\Facades\DB::transaction(function () use (
            $shiftSlot,
            $monthStart,
            $monthEnd,
            $originalRequiredCount,
            $originalUserIds,
            $reason,
            $notifyLine
        ) {
            // 月内の勤務枠をロック
            $monthSlots = ShiftSlot::whereBetween('work_date', [
                $monthStart,
                $monthEnd,
            ])
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $currentSlot = $monthSlots->firstWhere('id', $shiftSlot->id);

            if (!$currentSlot) {
                return ['status' => 'stale'];
            }

            // 月全体が正式確定済みか確認
            if ($monthSlots->contains(fn ($slot) => $slot->status !== 'locked')) {
                return ['status' => 'invalid_status'];
            }

            // 最後の勤務枠の削除を禁止
            if ($monthSlots->count() <= 1) {
                return ['status' => 'last_slot'];
            }

            // 現在の勤務スタッフを取得
            $currentShifts = $currentSlot->shifts()
                ->lockForUpdate()
                ->get();

            $currentUserIds = $currentShifts
                ->pluck('user_id')
                ->map(fn ($id) => (int) $id)
                ->sort()
                ->values()
                ->all();

            $currentRequiredCount = (int) $currentSlot->required_staff_count;

            // 古い画面からの操作を拒否
            if (
                $originalRequiredCount !== $currentRequiredCount ||
                $originalUserIds !== $currentUserIds
            ) {
                return ['status' => 'stale'];
            }

            $workDate = Carbon::parse($currentSlot->work_date)->toDateString();
            $shiftType = $currentSlot->shift_type;
            $slotId = $currentSlot->id;

            // 変更前の情報を保存
            $beforeData = [
                'status' => $currentSlot->status,
                'required_staff_count' => $currentRequiredCount,
                'start_time' => $currentSlot->start_time,
                'end_time' => $currentSlot->end_time,
                'user_ids' => $currentUserIds,
                'staff' => User::whereIn('id', $currentUserIds)
                    ->orderBy('id')
                    ->get(['id', 'name'])
                    ->toArray(),
            ];

            // 休業日情報を登録
            StoreHolidayDate::firstOrCreate([
                'holiday_date' => $workDate,
                'shift_type' => $shiftType,
            ]);

            // 変更後の情報
            $afterData = [
                'status' => 'closed',
                'required_staff_count' => 0,
                'user_ids' => [],
                'staff' => [],
            ];

            // 変更履歴を保存
            ShiftChangeLog::create([
                'shift_slot_id' => $slotId,
                'changed_by' => Auth::id(),
                'work_date' => $workDate,
                'shift_type' => $shiftType,
                'change_type' => 'close',
                'before_data' => $beforeData,
                'after_data' => $afterData,
                'reason' => $reason,
                'unavailable_consent' => false,
                'notify_line' => $notifyLine,
            ]);

            // 勤務枠を削除
            // 関連する勤務割当も外部キーの制約によって削除される
            $currentSlot->delete();

            return [
                'status' => 'closed',
                'slot_id' => $slotId,
                'work_date' => $workDate,
                'shift_type' => $shiftType,
                'added_user_ids' => [],
                'removed_user_ids' => $currentUserIds,
                'notify_line' => $notifyLine,
            ];
        });

        $redirect = redirect()->to('/admin?month=' . $targetMonth);

        // 異常系の処理
        if ($result['status'] === 'stale') {
            return $redirect->with(
                'error',
                '画面を開いた後にシフトが変更されました。最新の内容を確認してください。'
            );
        }

        if ($result['status'] === 'invalid_status') {
            return $redirect->with(
                'error',
                '月全体が正式確定済みの場合のみ臨時休業に変更できます。'
            );
        }

        if ($result['status'] === 'last_slot') {
            return $redirect->with(
                'error',
                '月内最後の勤務枠を臨時休業に変更することはできません。'
            );
        }

        // DB更新完了後にLINE通知を送信
        $notificationSummary = $this->sendLockedShiftChangeNotifications($result);

        $message = '臨時休業に変更しました。';

        if ($notificationSummary['success'] > 0) {
            $message .= " LINE送信成功：{$notificationSummary['success']}人。";
        }

        if ($notificationSummary['failed'] > 0) {
            $message .= " LINE送信失敗：{$notificationSummary['failed']}人。";
        }

        if ($notificationSummary['unlinked'] > 0) {
            $message .= " LINE未連携：{$notificationSummary['unlinked']}人。";
        }

        if (
            $notificationSummary['failed'] > 0 ||
            $notificationSummary['unlinked'] > 0
        ) {
            return $redirect->with(
                'error',
                $message . ' 通知できなかったスタッフには個別に連絡してください。'
            );
        }

        return $redirect->with('success', $message);
    }

    public function reopenLockedShift(
        Request $request,
        StoreHolidayDate $storeHolidayDate
    ) {
        // 管理者権限の確認
        if (Auth::user()->role !== 'admin') {
            abort(403);
        }

        // 入力内容の検証
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $reason = $validated['reason'] ?? null;

        $workDate = Carbon::parse($storeHolidayDate->holiday_date);
        $targetMonth = $workDate->format('Y-m');

        $monthStart = $workDate->copy()->startOfMonth()->toDateString();
        $monthEnd = $workDate->copy()->endOfMonth()->toDateString();

        // DBの更新処理
        $result = \Illuminate\Support\Facades\DB::transaction(function () use (
            $storeHolidayDate,
            $monthStart,
            $monthEnd,
            $reason
        ) {
            // 月内の勤務枠をロック
            $monthSlots = ShiftSlot::whereBetween('work_date', [
                $monthStart,
                $monthEnd,
            ])
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            // 月全体が正式確定済みか確認
            if (
                $monthSlots->isEmpty() ||
                $monthSlots->contains(fn ($slot) => $slot->status !== 'locked')
            ) {
                return ['status' => 'invalid_status'];
            }

            // 現在の休業日情報を取得
            $currentHoliday = StoreHolidayDate::whereKey($storeHolidayDate->id)
                ->lockForUpdate()
                ->first();

            if (!$currentHoliday) {
                return ['status' => 'stale'];
            }

            $workDate = Carbon::parse(
                $currentHoliday->holiday_date
            )->toDateString();

            $shiftType = $currentHoliday->shift_type;

            // 同じ勤務枠がすでに存在していないか確認
            $existingSlot = $monthSlots->first(function ($slot) use (
                $workDate,
                $shiftType
            ) {
                return Carbon::parse($slot->work_date)->toDateString() === $workDate
                    && $slot->shift_type === $shiftType;
            });

            if ($existingSlot) {
                return ['status' => 'slot_exists'];
            }

            // 昼夜に応じた勤務時間
            $startTime = $shiftType === 'lunch'
                ? '11:00:00'
                : '17:00:00';

            $endTime = $shiftType === 'lunch'
                ? '15:30:00'
                : '22:00:00';

            // 変更前の情報
            $beforeData = [
                'status' => 'closed',
                'required_staff_count' => 0,
                'user_ids' => [],
                'staff' => [],
            ];

            // 休業日情報を削除
            $currentHoliday->delete();

            // 正式確定済みの勤務枠を新規作成
            $newSlot = ShiftSlot::create([
                'work_date' => $workDate,
                'shift_type' => $shiftType,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'required_staff_count' => 1,
                'status' => 'locked',
            ]);

            // 変更後の情報
            $afterData = [
                'status' => 'locked',
                'required_staff_count' => 1,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'user_ids' => [],
                'staff' => [],
            ];

            // 変更履歴を保存
            ShiftChangeLog::create([
                'shift_slot_id' => $newSlot->id,
                'changed_by' => Auth::id(),
                'work_date' => $workDate,
                'shift_type' => $shiftType,
                'change_type' => 'reopen',
                'before_data' => $beforeData,
                'after_data' => $afterData,
                'reason' => $reason,
                'unavailable_consent' => false,
                'notify_line' => false,
            ]);

            return [
                'status' => 'reopened',
                'slot_id' => $newSlot->id,
            ];
        });

        $redirect = redirect()->to('/admin?month=' . $targetMonth);

        // 異常系の処理
        if ($result['status'] === 'invalid_status') {
            return $redirect->with(
                'error',
                '月全体が正式確定済みの場合のみ営業再開できます。'
            );
        }

        if ($result['status'] === 'stale') {
            return $redirect->with(
                'error',
                '休業日情報が変更されています。最新の内容を確認してください。'
            );
        }

        if ($result['status'] === 'slot_exists') {
            return $redirect->with(
                'error',
                '対象の勤務枠がすでに存在しています。勤務枠と休業日情報を確認してください。'
            );
        }

        // 営業再開後は既存の個別変更画面へ移動
        return redirect()
            ->route('admin.shifts.locked.edit', $result['slot_id'])
            ->with(
                'success',
                '営業を再開しました。続けて勤務スタッフを割り当ててください。'
            );
    }

    public function updateLockedShift(Request $request, ShiftSlot $shiftSlot)
    {
        // 管理者権限の確認
        if (Auth::user()->role !== 'admin') {
            abort(403);
        }

        // 正式確定済みの勤務枠のみ変更可能
        if ($shiftSlot->status !== 'locked') {
            abort(403, '正式確定済みのシフトのみ個別変更できます。');
        }

        // 入力内容の検証
        $validated = $request->validate([
            'required_staff_count' => [
                'required',
                'integer',
                'min:1',
                'max:20',
            ],

            'staff_selection_present' => [
                'required',
                'in:1',
            ],

            'user_ids' => [
                'sometimes',
                'array',
                'max:20',
            ],

            'user_ids.*' => [
                'required',
                'integer',
                'distinct',
                \Illuminate\Validation\Rule::exists('users', 'id')
                    ->where('role', 'staff'),
            ],

            'original_required_staff_count' => [
                'required',
                'integer',
                'min:1',
                'max:20',
            ],

            'original_user_ids' => [
                'required',
                'string',
                'json',
            ],

            'reason' => [
                'nullable',
                'string',
                'max:500',
            ],

            'notify_line' => [
                'required',
                'boolean',
            ],

            'unavailable_consent' => [
                'sometimes',
                'boolean',
            ],

            'confirmed_unavailable_user_ids' => [
                'required',
                'string',
                'json',
            ],
        ]);

        // 変更後の必要人数
        $requiredCount = (int) $validated['required_staff_count'];

        // 変更後の勤務スタッフID
        $newUserIds = collect($validated['user_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->sort()
            ->values()
            ->all();

        // 必要人数を超える割当を禁止
        if (count($newUserIds) > $requiredCount) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'user_ids' => '勤務スタッフの人数が必要人数を超えています。',
            ]);
        }

        // 変更理由・通知設定・本人了承
        $reason = $validated['reason'] ?? null;
        $notifyLine = $request->boolean('notify_line');
        $unavailableConsent = $request->boolean('unavailable_consent');

        // 画面を開いた時点の必要人数
        $originalRequiredCount = (int) $validated['original_required_staff_count'];

        // 画面を開いた時点の勤務スタッフID
        $originalUserIds = json_decode($validated['original_user_ids']);

        // 変更前のスタッフ情報が正しい形式か確認
        if (
            !is_array($originalUserIds)
            || collect($originalUserIds)->contains(
                fn ($id) => !is_int($id) || $id < 1
            )
        ) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'original_user_ids' => '変更前のスタッフ情報が不正です。',
            ]);
        }

        // 比較できる形式に統一
        $originalUserIds = collect($originalUserIds)
            ->sort()
            ->values()
            ->all();// 画面を開いた時点の必要人数
        $originalRequiredCount = (int) $validated['original_required_staff_count'];

        // 画面を開いた時点の勤務スタッフID
        $originalUserIds = json_decode($validated['original_user_ids']);

        // 変更前のスタッフ情報が正しい形式か確認
        if (
            !is_array($originalUserIds)
            || collect($originalUserIds)->contains(
                fn ($id) => !is_int($id) || $id < 1
            )
        ) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'original_user_ids' => '変更前のスタッフ情報が不正です。',
            ]);
        }

        // 比較できる形式に統一
        $originalUserIds = collect($originalUserIds)
            ->sort()
            ->values()
            ->all();

        $result = \Illuminate\Support\Facades\DB::transaction(function () use (
            $request,
            $shiftSlot,
            $requiredCount,
            $newUserIds,
            $originalRequiredCount,
            $originalUserIds,
            $reason,
            $notifyLine,
            $unavailableConsent
        ) {
            // 最新の勤務枠を取得してロック
            $currentSlot = ShiftSlot::whereKey($shiftSlot->id)
                ->lockForUpdate()
                ->first();

            // 勤務枠の存在確認
            if (!$currentSlot) {
                abort(404, '対象の勤務枠が存在しません。');
            }

            // 正式確定状態を再確認
            if ($currentSlot->status !== 'locked') {
                abort(403, '正式確定済みのシフトのみ個別変更できます。');
            }

            // 現在の勤務スタッフを取得
            $currentShifts = $currentSlot->shifts()
                ->lockForUpdate()
                ->get();

            $currentUserIds = $currentShifts
                ->pluck('user_id')
                ->map(fn ($id) => (int) $id)
                ->sort()
                ->values()
                ->all();

            // 現在の必要人数
            $currentRequiredCount = (int) $currentSlot->required_staff_count;

            // 画面を開いた後に別の変更が行われていないか確認
            if (
                $originalRequiredCount !== $currentRequiredCount
                || $originalUserIds !== $currentUserIds
            ) {
                return [
                    'status' => 'stale',
                ];
            }

            // 新たに追加されるスタッフ
            $addedUserIds = array_values(
                array_diff($newUserIds, $currentUserIds)
            );

            // 勤務が取り消されるスタッフ
            $removedUserIds = array_values(
                array_diff($currentUserIds, $newUserIds)
            );

            // 必要人数が変更されたか
            $requiredCountChanged =
                $requiredCount !== $currentRequiredCount;

            // 変更がなければ処理を終了
            if (
                empty($addedUserIds)
                && empty($removedUserIds)
                && !$requiredCountChanged
            ) {
                return [
                    'status' => 'unchanged',
                ];
            }

            // 最新の出勤不可情報を取得
            $unavailableUserIds = $this->getUnavailableUserIdsForSlot(
                $currentSlot
            );

            // 新規割当スタッフのうち、出勤不可のスタッフを抽出
            $unavailableAddedUserIds = array_values(
                array_intersect($addedUserIds, $unavailableUserIds)
            );

            // 出勤不可スタッフへの割当には本人了承が必要
            $confirmedUnavailableUserIds = json_decode(
            $request->input('confirmed_unavailable_user_ids')
        );

        if (
            !is_array($confirmedUnavailableUserIds)
            || collect($confirmedUnavailableUserIds)->contains(
                fn ($id) => !is_int($id) || $id < 1
            )
        ) {
            return [
                'status' => 'consent_required',
            ];
        }

        sort($confirmedUnavailableUserIds);
        sort($unavailableAddedUserIds);

        if (
            $confirmedUnavailableUserIds !== $unavailableAddedUserIds
            || (
                !empty($unavailableAddedUserIds)
                && !$unavailableConsent
            )
        ) {
            return [
                'status' => 'consent_required',
            ];
        }
                // 変更前の状態を記録
                $beforeData = [
                    'status' => $currentSlot->status,
                    'required_staff_count' => $currentRequiredCount,
                    'user_ids' => $currentUserIds,
                    'staff' => User::whereIn('id', $currentUserIds)
                        ->orderBy('id')
                        ->get(['id', 'name'])
                        ->toArray(),
                ];
                // 勤務が取り消されるスタッフを削除
                if (!empty($removedUserIds)) {
                    $currentSlot->shifts()
                        ->whereIn('user_id', $removedUserIds)
                        ->delete();
                }

                // 新たに勤務するスタッフを追加
                foreach ($addedUserIds as $userId) {
                    Shift::firstOrCreate([
                        'shift_slot_id' => $currentSlot->id,
                        'user_id' => $userId,
                    ]);
                }

                // 必要人数を更新
                if ($requiredCountChanged) {
                    $currentSlot->update([
                        'required_staff_count' => $requiredCount,
                    ]);
                }

                // 変更後の状態を記録
                $afterData = [
                    'status' => $currentSlot->status,
                    'required_staff_count' => $requiredCount,
                    'user_ids' => $newUserIds,
                    'staff' => User::whereIn('id', $newUserIds)
                        ->orderBy('id')
                        ->get(['id', 'name'])
                        ->toArray(),

                    // 出勤不可から例外的に割り当てたスタッフ
                    'unavailable_override_user_ids' => $unavailableAddedUserIds,
                ];

                // 変更履歴を保存
                ShiftChangeLog::create([
                    'shift_slot_id' => $currentSlot->id,
                    'changed_by' => Auth::id(),
                    'work_date' => $currentSlot->work_date,
                    'shift_type' => $currentSlot->shift_type,
                    'change_type' => 'edit',
                    'before_data' => $beforeData,
                    'after_data' => $afterData,
                    'reason' => $reason,
                    'unavailable_consent' =>
                        !empty($unavailableAddedUserIds) && $unavailableConsent,
                    'notify_line' => $notifyLine,
                ]);

                // 保存結果を返す
                return [
                    'status' => 'updated',
                    'slot_id' => $currentSlot->id,
                    'work_date' => Carbon::parse($currentSlot->work_date)
                        ->toDateString(),
                    'shift_type' => $currentSlot->shift_type,
                    'added_user_ids' => $addedUserIds,
                    'removed_user_ids' => $removedUserIds,
                    'required_count_changed' => $requiredCountChanged,
                    'notify_line' => $notifyLine,
                ];
            });

        // 古い画面からの変更を拒否
        if ($result['status'] === 'stale') {
            return redirect()
                ->route('admin.shifts.locked.edit', $shiftSlot)
                ->with(
                    'error',
                    '画面を開いた後にシフトが変更されました。最新の内容を確認してから、再度変更してください。'
                );
        }

        // 変更がない場合
        if ($result['status'] === 'unchanged') {
            return redirect()
                ->route('admin.shifts.locked.edit', $shiftSlot)
                ->with('success', '変更された項目はありません。');
        }

        // 本人了承が確認されていない場合
        if ($result['status'] === 'consent_required') {
            return redirect()
                ->route('admin.shifts.locked.edit', $shiftSlot)
                ->with(
                    'error',
                    '出勤不可スタッフが含まれています。本人の了承を確認してから、再度変更してください。'
                );
        }

        // 正常に変更された場合
        if ($result['status'] === 'updated') {
            $targetMonth = Carbon::parse($result['work_date'])->format('Y-m');

            // 変更対象者へのLINE通知
            $notificationSummary = $this->sendLockedShiftChangeNotifications($result);

            // 管理者への結果メッセージ
            $message = '確定済みシフトを変更しました。';

            if ($notificationSummary['success'] > 0) {
                $message .= " LINE送信成功：{$notificationSummary['success']}人。";
            }

            if ($notificationSummary['failed'] > 0) {
                $message .= " LINE送信失敗：{$notificationSummary['failed']}人。";
            }

            if ($notificationSummary['unlinked'] > 0) {
                $message .= " LINE未連携：{$notificationSummary['unlinked']}人。";
            }

            $redirect = redirect()
                ->to('/admin?month=' . $targetMonth)
                ->withFragment('shift-slot-' . $result['slot_id']);

            // 通知できなかったスタッフがいる場合
            if (
                $notificationSummary['failed'] > 0
                || $notificationSummary['unlinked'] > 0
            ) {
                return $redirect->with(
                    'error',
                    $message . ' 通知できなかったスタッフには個別に連絡してください。'
                );
            }

            return $redirect->with('success', $message);
        }


        return redirect()->route(
            'admin.shifts.locked.edit',
            $shiftSlot
        );
    }

    public function printShifts(Request $request)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403);
        }

        $targetMonth = $request->input('month', Carbon::today()->format('Y-m'));

        $startOfMonth = Carbon::parse($targetMonth . '-01')->startOfMonth();
        $endOfMonth = Carbon::parse($targetMonth . '-01')->endOfMonth();

        $shiftSlots = ShiftSlot::with(['shifts.user'])
            ->whereBetween('work_date', [
                $startOfMonth->toDateString(),
                $endOfMonth->toDateString(),
            ])
            ->orderBy('work_date')
            ->orderBy('shift_type')
            ->get()
            ->groupBy('work_date');

        return view('admin.print-shifts', compact('shiftSlots', 'targetMonth'));
    }
    public function resolveUnavailableConflicts(Request $request)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403);
        }

        $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $targetMonth = $request->input('month')
            ?? Carbon::today()->addMonthNoOverflow()->format('Y-m');

        $startOfMonth = Carbon::parse($targetMonth . '-01')->startOfMonth();
        $endOfMonth = Carbon::parse($targetMonth . '-01')->endOfMonth();

        // 下書き・仮公開中の割当から矛盾を検出
        $conflictShifts = Shift::with('shiftSlot')
            ->whereHas('shiftSlot', function ($query) use ($startOfMonth, $endOfMonth) {
                $query
                    ->whereBetween('work_date', [
                        $startOfMonth->toDateString(),
                        $endOfMonth->toDateString(),
                    ])
                    ->whereIn('status', ['draft', 'published']);
            })
            ->get()
            ->filter(function ($shift) {

                $slot = $shift->shiftSlot;

                $weekday = Carbon::parse($slot->work_date)->dayOfWeek;

                // 日付指定の出勤不可
                $hasUnavailableDate = UnavailableDate::where('user_id', $shift->user_id)
                    ->where('date', $slot->work_date)
                    ->where('shift_type', $slot->shift_type)
                    ->exists();

                // 曜日固定の出勤不可
                $hasUnavailableWeekday = UnavailableWeekday::where('user_id', $shift->user_id)
                    ->where('weekday', $weekday)
                    ->where('shift_type', $slot->shift_type)
                    ->exists();

                return $hasUnavailableDate || $hasUnavailableWeekday;
            });

        // 矛盾がなければ何も変更しない
        if ($conflictShifts->isEmpty()) {
            return redirect('/admin?month=' . $targetMonth)
                ->with('success', '矛盾するシフトはありませんでした。');
        }

        // 矛盾が発生した勤務枠のIDを取得
        $affectedSlotIds = $conflictShifts
            ->pluck('shift_slot_id')
            ->unique()
            ->values()
            ->toArray();

        $deletedCount = $conflictShifts->count();

        // 削除と再割当を一つの処理として実行
        \Illuminate\Support\Facades\DB::transaction(function () use (
            $conflictShifts,
            $targetMonth,
            $affectedSlotIds
        ) {
            foreach ($conflictShifts as $shift) {
                $shift->delete();
            }

            // 矛盾が発生した勤務枠だけ再割当
            $this->autoAssignShifts(
                $targetMonth,
                $affectedSlotIds
            );
        });

        // 再割当後の不足人数を確認
        $affectedSlots = ShiftSlot::withCount('shifts')
            ->whereIn('id', $affectedSlotIds)
            ->get();

        $shortageCount = $affectedSlots->sum(function ($slot) {
            return max(
                0,
                $slot->required_staff_count - $slot->shifts_count
            );
        });

        $message = $deletedCount . '件の矛盾シフトを解除し、'
            . count($affectedSlotIds) . '勤務枠を再調整しました。';

        if ($shortageCount > 0) {
            $message .= ' ただし、延べ' . $shortageCount
                . '人分の勤務枠が不足しています。手動で調整してください。';
        } else {
            $message .= ' 対象勤務枠の必要人数を確保できました。';
        }

        return redirect('/admin?month=' . $targetMonth)
            ->with('success', $message);
    }

    private function autoAssignShifts($targetMonth, ?array $slotIds = null)    {
        $startOfMonth = Carbon::parse($targetMonth . '-01')->startOfMonth();
        $endOfMonth = Carbon::parse($targetMonth . '-01')->endOfMonth();

        $slots = ShiftSlot::with('shifts')
            ->whereBetween('work_date', [
                $startOfMonth->toDateString(),
                $endOfMonth->toDateString(),
            ])
            ->whereIn('status', ['draft', 'published'])
            ->when($slotIds !== null, function ($query) use ($slotIds) {
                $query->whereIn('id', $slotIds);
            })
            ->orderBy('work_date')
            ->orderBy('shift_type')
            ->get();

        foreach ($slots as $slot) {

            if ($slot->status === 'locked') {
                continue;
            }

            $weekday = Carbon::parse($slot->work_date)->dayOfWeek;

            if ($slot->shifts->count() >= $slot->required_staff_count) {
                continue;
            }

            $users = User::where('role', 'staff')->get();

            $availableUsers = $users->filter(function ($user) use ($slot, $weekday) {

                // すでにこの勤務枠に割り当てられている場合は除外
                if ($slot->shifts->contains('user_id', $user->id)) {
                    return false;
                }

                $hasUnavailableWeekday = UnavailableWeekday::where('user_id', $user->id)
                    ->where('weekday', $weekday)
                    ->where('shift_type', $slot->shift_type)
                    ->exists();

                if ($hasUnavailableWeekday) {
                    return false;
                }

                $hasUnavailableDate = UnavailableDate::where('user_id', $user->id)
                    ->where('date', $slot->work_date)
                    ->where('shift_type', $slot->shift_type)
                    ->exists();

                if ($hasUnavailableDate) {
                    return false;
                }

                return true;
            });

            $neededCount = $slot->required_staff_count - $slot->shifts->count();

            $selectedUsers = $availableUsers
                ->shuffle()
                ->sortBy(function ($user) use ($slot, $startOfMonth, $endOfMonth) {

            $score = 0;

            $totalShiftCount = Shift::where('user_id', $user->id)
                ->whereHas('shiftSlot', function ($query) use ($startOfMonth, $endOfMonth) {
                    $query->whereBetween('work_date', [
                        $startOfMonth->toDateString(),
                        $endOfMonth->toDateString(),
                    ]);
                })
                ->count();

            $score += $totalShiftCount;

                    $previousDate = Carbon::parse($slot->work_date)
                        ->subDay()
                        ->toDateString();

                    $workedPreviousDay = Shift::where('user_id', $user->id)
                        ->whereHas('shiftSlot', function ($query) use ($previousDate) {
                            $query->where('work_date', $previousDate);
                        })
                        ->exists();

                    if ($workedPreviousDay) {
                        $score += 10;
                    }

                    $workedSameDay = Shift::where('user_id', $user->id)
                        ->whereHas('shiftSlot', function ($query) use ($slot) {
                            $query->where('work_date', $slot->work_date);
                        })
                        ->exists();

                    if ($workedSameDay) {
                        $score += 20;
                    }

                    return $score;

                })
                ->take($neededCount);

            foreach ($selectedUsers as $selectedUser) {

                Shift::firstOrCreate([
                    'user_id' => $selectedUser->id,
                    'shift_slot_id' => $slot->id,
                ]);
            }
        }
    }

    public function updateLineUserId(Request $request, User $user)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403);
        }

        $request->validate([
            'line_user_id' => ['nullable', 'string', 'max:255'],
        ]);

        $user->update([
            'line_user_id' => $request->line_user_id,
        ]);

        return redirect()->back()
            ->with('success', $user->name . ' のLINE IDを更新しました。');
    }

    private function sendLineMessage($lineUserId, $message)
    {
        $token = config('services.line.channel_access_token');

        $response = \Illuminate\Support\Facades\Http::withToken($token)
            ->post('https://api.line.me/v2/bot/message/push', [
                'to' => $lineUserId,
                'messages' => [
                    [
                        'type' => 'text',
                        'text' => $message,
                    ],
                ],
            ]);

        return $response->successful();
    }


    private function sendLockedShiftChangeNotifications(array $result): array
    {
        $summary = [
            'success' => 0,
            'failed' => 0,
            'unlinked' => 0,
        ];

        // LINE通知がOFFの場合は送信しない
        if (!$result['notify_line']) {
            return $summary;
        }

        // 変更対象者を取得
        $addedUserIds = $result['added_user_ids'];
        $removedUserIds = $result['removed_user_ids'];

        // 必要人数のみの変更など、通知対象者がいない場合
        if (empty($addedUserIds) && empty($removedUserIds)) {
            return $summary;
        }

        // 日付と勤務区分を整形
        $workDate = Carbon::parse($result['work_date']);

        $dateLabel = $workDate
            ->locale('ja')
            ->isoFormat('M/D（ddd）');

        $shiftLabel = $result['shift_type'] === 'lunch'
            ? 'ランチ'
            : '夜';

        // 通知対象者と通知内容をまとめる
        $notificationGroups = [
            [
                'user_ids' => $addedUserIds,
                'description' => '以下の勤務が追加されました。',
            ],
            [
                'user_ids' => $removedUserIds,
                'description' => '以下の勤務が取り消されました。',
            ],
        ];

        foreach ($notificationGroups as $group) {

            $message = "📅 シフト変更のお知らせ\n\n"
                . $group['description'] . "\n\n"
                . "{$dateLabel} {$shiftLabel}\n\n"
                . "最新のシフトをご確認ください。\n"
                . config('app.url');

            $users = User::whereIn('id', $group['user_ids'])
                ->where('role', 'staff')
                ->get();

            foreach ($users as $user) {

                // LINE未連携のスタッフ
                if (empty($user->line_user_id)) {
                    $summary['unlinked']++;
                    continue;
                }

                try {
                    $sent = $this->sendLineMessage(
                        $user->line_user_id,
                        $message
                    );

                    if ($sent) {
                        $summary['success']++;
                    } else {
                        $summary['failed']++;
                    }

                } catch (\Exception $e) {
                    $summary['failed']++;

                    \Illuminate\Support\Facades\Log::error(
                        '確定済みシフトの変更通知に失敗しました。',
                        [
                            'user_id' => $user->id,
                            'shift_slot_id' => $result['slot_id'],
                            'error' => $e->getMessage(),
                        ]
                    );
                }
            }
        }

        return $summary;
    }

    public function sendTestLine(User $user)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403);
        }

        if (!$user->line_user_id) {
            return redirect()->back()
                ->with('success', $user->name . ' のLINE User IDが未登録です。');
        }

        $message = "シフト管理システムからのテスト通知です。\n"
            . $user->name . "さん、LINE通知の設定が完了しました。";

        $sent = $this->sendLineMessage($user->line_user_id, $message);

        if (!$sent) {
            return redirect()->back()
                ->with('success', 'LINE通知の送信に失敗しました。User IDまたはトークンを確認してください。');
        }

        return redirect()->back()
            ->with('success', $user->name . ' にLINEテスト通知を送信しました。');
    }


    public function sendTomorrowReminders(Request $request)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403);
        }

        try {
            $exitCode = \Illuminate\Support\Facades\Artisan::call(
                'shifts:send-tomorrow-reminders'
            );

            $output = trim(
                \Illuminate\Support\Facades\Artisan::output()
            );

            if ($exitCode !== 0) {
                return redirect()->back()->with(
                    'error',
                    $output . ' 通知結果を確認してください。'
                );
            }

            return redirect()->back()->with('success', $output);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error(
                '手動前日勤務通知の実行に失敗しました。',
                [
                    'exception' => get_class($e),
                ]
            );

            return redirect()->back()->with(
                'error',
                '前日勤務通知の実行中にエラーが発生しました。送信状況を確認してください。'
            );
        }
    }

    public function storeHolidayDate(Request $request)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403);
        }

        $request->validate([
            'month' => ['required', 'date_format:Y-m'],
            'holidays' => ['nullable', 'array'],
            'holidays.*' => ['required', 'array'],
            'holidays.*.*' => ['required', 'in:lunch,dinner'],
            'confirmed_shift_ids' => ['required', 'string', 'json'],
        ]);

        // 管理者が確認した割当IDを取得
        $confirmedShiftIds = json_decode(
            $request->input('confirmed_shift_ids'),
            true
        );

        // 割当IDの形式を検証
        if (
            !is_array($confirmedShiftIds) ||
            !array_is_list($confirmedShiftIds)
        ) {
            abort(422, '確認済み割当IDの形式が正しくありません。');
        }

        foreach ($confirmedShiftIds as $id) {
            if (!is_int($id) || $id <= 0) {
                abort(422, '確認済み割当IDが正しくありません。');
            }
        }

        // 比較のために昇順に並べ替える
        sort($confirmedShiftIds, SORT_NUMERIC);

        $targetMonth = $request->input('month');

        $startOfMonth = Carbon::parse($targetMonth . '-01')->startOfMonth();
        $endOfMonth = Carbon::parse($targetMonth . '-01')->endOfMonth();

        $dateRange = [
            $startOfMonth->toDateString(),
            $endOfMonth->toDateString(),
        ];

    // 対象月の勤務枠の状態を取得
    $statuses = ShiftSlot::whereBetween('work_date', $dateRange)
        ->distinct()
        ->pluck('status');

    // 正式確定済みの月は通常の休業日変更を禁止
    if ($statuses->contains('locked')) {
        return redirect('/admin?month=' . $targetMonth)
            ->with('error', '正式確定済みの月の休業日は変更できません。');
    }

    // 勤務枠が既に存在するか
    $hasExistingSlots = $statuses->isNotEmpty();

    // 新規勤務枠に引き継ぐ公開状態
    $newSlotStatus = $statuses->contains('published')
        ? 'published'
        : 'draft';

        // 新しい休業日設定を整理
        $newHolidays = collect();

        foreach ($request->input('holidays') ?? [] as $date => $shiftTypes) {

            try {
                $dateObject = Carbon::createFromFormat('!Y-m-d', $date);

                if (
                    !$dateObject ||
                    $dateObject->format('Y-m-d') !== $date ||
                    $dateObject->format('Y-m') !== $targetMonth
                ) {
                    throw new \InvalidArgumentException();
                }
            } catch (\Exception $e) {
                return redirect('/admin?month=' . $targetMonth)
                    ->with('error', '休業日の日付が正しくありません。');
            }

            foreach ($shiftTypes as $shiftType) {

                $key = $date . '_' . $shiftType;

                $newHolidays->put($key, [
                    'holiday_date' => $date,
                    'shift_type' => $shiftType,
                ]);
            }
        }

        // 現在の休業日設定を取得
        $existingHolidays = StoreHolidayDate::whereBetween(
            'holiday_date',
            $dateRange
        )->get()->keyBy(function ($holiday) {

            return Carbon::parse($holiday->holiday_date)->toDateString()
                . '_' . $holiday->shift_type;
        });

        // 追加対象
        $toAdd = $newHolidays->diffKeys($existingHolidays);

        // 削除対象
        $toDelete = $existingHolidays->diffKeys($newHolidays);

       // 仮公開済みの月の公開状態が消失することを防ぐ
        if ($newSlotStatus === 'published') {

            $remainingSlotCount = ShiftSlot::whereBetween(
                'work_date',
                $dateRange
            )->get()->filter(function ($slot) use ($newHolidays) {

                $key = Carbon::parse($slot->work_date)->toDateString()
                    . '_' . $slot->shift_type;

                return !$newHolidays->has($key);

            })->count();

            if ($remainingSlotCount === 0) {
                return redirect('/admin?month=' . $targetMonth)
                    ->with(
                        'error',
                        '仮公開済みの月の勤務枠をすべて休業にすることはできません。'
                    );
            }
        }

        // 休業日設定と勤務枠を一括更新
        \Illuminate\Support\Facades\DB::transaction(function () use (
            $toAdd,
            $toDelete,
            $hasExistingSlots,
            $newSlotStatus,
            $confirmedShiftIds,
            $dateRange
        ) {

            // 対象月の勤務枠をロックして取得
            $currentSlots = ShiftSlot::whereBetween(
                'work_date',
                $dateRange
            )
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            // 正式確定されていないか再確認
            if ($currentSlots->contains('status', 'locked')) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'holidays' => '正式確定済みの月の休業日は変更できません。',
                ]);
            }

            // 新たに休業となる勤務枠のIDを取得
            $affectedSlotIds = $currentSlots
                ->filter(function ($slot) use ($toAdd) {

                    $key = Carbon::parse($slot->work_date)
                        ->toDateString()
                        . '_' . $slot->shift_type;

                    return $toAdd->has($key);

                })
                ->pluck('id')
                ->toArray();

            // 実際に削除されるスタッフ割当を取得
            $actualShiftIds = Shift::whereIn(
                'shift_slot_id',
                $affectedSlotIds
            )
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->pluck('id')
                ->map(function ($id) {
                    return (int) $id;
                })
                ->toArray();

            sort($actualShiftIds, SORT_NUMERIC);

            // 管理者が確認した割当と実際の削除対象を照合
            if ($confirmedShiftIds !== $actualShiftIds) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'holidays' => '勤務予定が変更されているか、削除確認が完了していません。最新の勤務予定を確認してから、もう一度保存してください。',
                ]);
            }

            // 休業日の解除
            foreach ($toDelete as $holiday) {

                $date = Carbon::parse($holiday->holiday_date);
                $shiftType = $holiday->shift_type;

                // 休業設定を削除
                $holiday->delete();

                // 勤務枠が未生成の月では何もしない
                if (!$hasExistingSlots) {
                    continue;
                }

                // 勤務時間を設定
                $startTime = $shiftType === 'lunch'
                    ? '11:00:00'
                    : '17:00:00';

                $endTime = $shiftType === 'lunch'
                    ? '15:30:00'
                    : '22:00:00';

                // 営業再開日の勤務枠を生成
                $this->createShiftSlotIfNotHoliday(
                    $date,
                    $date->dayOfWeek,
                    $shiftType,
                    $startTime,
                    $endTime,
                    $newSlotStatus
                );
            }

            // 休業日の追加
            foreach ($toAdd as $holiday) {

                // 対象の勤務枠を取得
                $slot = ShiftSlot::where(
                        'work_date',
                        $holiday['holiday_date']
                    )
                    ->where('shift_type', $holiday['shift_type'])
                    ->first();

                if ($slot) {

                    // 念のため正式確定済み勤務枠を保護
                    if ($slot->status === 'locked') {
                        throw new \RuntimeException(
                            '正式確定済みの勤務枠は削除できません。'
                        );
                    }

                    // スタッフの割当を削除
                    Shift::where('shift_slot_id', $slot->id)
                        ->delete();

                    // 勤務枠を削除
                    $slot->delete();
                }

                // 休業日設定を登録
                StoreHolidayDate::firstOrCreate($holiday);
            }
        });

        return redirect('/admin?month=' . $targetMonth)
            ->with(
                'success',
                $targetMonth . ' の店舗休業日を保存しました。'
                . ' 追加：' . $toAdd->count() . '件'
                . ' ／ 解除：' . $toDelete->count() . '件'
            );
    }

    public function regenerateShifts(Request $request)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403);
        }

        $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $targetMonth = $request->input('month')
            ?? Carbon::today()->addMonthNoOverflow()->format('Y-m');

        $startOfMonth = Carbon::parse($targetMonth . '-01')->startOfMonth();
        $endOfMonth = Carbon::parse($targetMonth . '-01')->endOfMonth();

        $dateRange = [
            $startOfMonth->toDateString(),
            $endOfMonth->toDateString(),
        ];

        // 仮公開・正式確定済みの勤務枠が存在するか確認
        $hasProtectedSlots = ShiftSlot::whereBetween('work_date', $dateRange)
            ->whereIn('status', ['published', 'locked'])
            ->exists();

        // 仮公開後の全リセットは禁止
        if ($hasProtectedSlots) {
            return redirect('/admin?month=' . $targetMonth)
                ->with(
                    'error',
                    '仮公開または正式確定済みのシフトは全リセットできません。'
                    . '矛盾解消・部分再割当、または個別変更を利用してください。'
                );
        }

        // 削除と勤務枠の再生成を一つの処理として扱う
        \Illuminate\Support\Facades\DB::transaction(function () use (
            $dateRange,
            $startOfMonth,
            $endOfMonth
        ) {

            // 下書き状態の勤務枠だけを取得
            $resettableSlotIds = ShiftSlot::whereBetween('work_date', $dateRange)
                ->where('status', 'draft')
                ->pluck('id')
                ->toArray();

            // 割当を削除
            Shift::whereIn('shift_slot_id', $resettableSlotIds)
                ->delete();

            // 勤務枠を削除
            ShiftSlot::whereIn('id', $resettableSlotIds)
                ->where('status', 'draft')
                ->delete();

            // 勤務枠を再生成
            $currentDate = $startOfMonth->copy();

            while ($currentDate <= $endOfMonth) {

                $weekday = $currentDate->dayOfWeek;

                $this->createShiftSlotIfNotHoliday(
                    $currentDate,
                    $weekday,
                    'lunch',
                    '11:00:00',
                    '15:30:00'
                );

                $this->createShiftSlotIfNotHoliday(
                    $currentDate,
                    $weekday,
                    'dinner',
                    '17:00:00',
                    '22:00:00'
                );

                $currentDate->addDay();
            }
        });

        return redirect('/admin?month=' . $targetMonth)
            ->with(
                'success',
                $targetMonth . ' のシフトを全リセットし、勤務枠を再生成しました。'
            );
    }
}