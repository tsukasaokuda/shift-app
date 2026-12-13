<?php

namespace App\Http\Controllers;

use App\Models\UnavailableDate;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UnavailableDateController extends Controller
{
    /**
     * 出勤不可日の月間一覧
     */
    public function index(Request $request)
    {
        $targetMonth = $request->input(
            'month',
            Carbon::today()->addMonthNoOverflow()->format('Y-m')
        );

        $startOfMonth = Carbon::parse($targetMonth . '-01')->startOfMonth();
        $endOfMonth = Carbon::parse($targetMonth . '-01')->endOfMonth();

        /** @var \App\Models\User $user */
        $user = Auth::user();

        // 対象月に登録済みの出勤不可日
        $unavailableDates = $user
            ->unavailableDates()
            ->whereBetween('date', [
                $startOfMonth->toDateString(),
                $endOfMonth->toDateString(),
            ])
            ->orderBy('date')
            ->get();

        // 月間一覧表示用の日付
        $calendarDays = collect();

        $currentDate = $startOfMonth->copy();

        while ($currentDate->lte($endOfMonth)) {
            $calendarDays->push($currentDate->copy());
            $currentDate->addDay();
        }

        // 月移動用
        $availableMonths = collect([
            Carbon::today()->subMonthNoOverflow()->format('Y-m'),
            Carbon::today()->format('Y-m'),
            Carbon::today()->addMonthNoOverflow()->format('Y-m'),
            Carbon::today()->addMonthsNoOverflow(2)->format('Y-m'),
        ]);

        return view('unavailable.index', compact(
            'unavailableDates',
            'targetMonth',
            'availableMonths',
            'calendarDays'
        ));
    }

    /**
     * 対象月の出勤不可日を一括保存
     */
    public function store(Request $request)
    {
        $request->validate([
            'month' => ['required', 'date_format:Y-m'],
            'unavailable' => ['nullable', 'array'],
            'unavailable.*' => ['nullable', 'array'],
            'unavailable.*.*' => ['in:lunch,dinner'],
        ]);

        $targetMonth = $request->input('month');

        $startOfMonth = Carbon::parse($targetMonth . '-01')->startOfMonth();
        $endOfMonth = Carbon::parse($targetMonth . '-01')->endOfMonth();

        $userId = Auth::id();

        /*
         * このスタッフの「対象月」だけを一度削除する。
         * 他の月・他のスタッフのデータには触れない。
         */
        UnavailableDate::where('user_id', $userId)
            ->whereBetween('date', [
                $startOfMonth->toDateString(),
                $endOfMonth->toDateString(),
            ])
            ->delete();

        /*
         * 現在チェックされている内容を再登録
         */
        foreach ($request->input('unavailable', []) as $date => $shiftTypes) {

            // 改ざん等で対象月以外の日付が送信されても登録しない
            try {
                $dateObject = Carbon::parse($date);
            } catch (\Exception $e) {
                continue;
            }

            if (
                $dateObject->lt($startOfMonth) ||
                $dateObject->gt($endOfMonth)
            ) {
                continue;
            }

            foreach ($shiftTypes as $shiftType) {
                UnavailableDate::create([
                    'user_id' => $userId,
                    'date' => $dateObject->toDateString(),
                    'shift_type' => $shiftType,
                ]);
            }
        }

        return redirect('/unavailable?month=' . $targetMonth)
            ->with('success', '出勤できない日を保存しました。');
    }

    /**
     * 旧UIとの互換用
     *
     * 月間一覧方式では基本的に使用しないが、
     * 現時点ではRouteを壊さないため残しておく。
     */
    public function destroy($id)
    {
        $unavailableDate = UnavailableDate::where('user_id', Auth::id())
            ->where('id', $id)
            ->firstOrFail();

        UnavailableDate::where('user_id', Auth::id())
            ->where('date', $unavailableDate->date)
            ->delete();

        return redirect(
            '/unavailable?month=' .
            Carbon::parse($unavailableDate->date)->format('Y-m')
        )->with('success', '出勤できない日を削除しました。');
    }
}