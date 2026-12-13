<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\Shift;
use Illuminate\Support\Facades\Auth;

class ShiftController extends Controller
{
    public function myShifts(Request $request)
    {
        $today = now()->toDateString();

        $targetMonth = $request->input('month', Carbon::today()->format('Y-m'));

        $startOfMonth = Carbon::parse($targetMonth . '-01')->startOfMonth();
        $endOfMonth = Carbon::parse($targetMonth . '-01')->endOfMonth();

        $shifts = Shift::with('shiftSlot')
            ->where('user_id', Auth::id())
            ->whereHas('shiftSlot', function ($query) use ($today, $startOfMonth, $endOfMonth) {
                $query
                    ->where('work_date', '>=', $today)
                    ->whereBetween('work_date', [
                        $startOfMonth->toDateString(),
                        $endOfMonth->toDateString(),
                    ])
                    ->whereIn('status', ['published', 'locked']);
            })
            ->get()
            ->sortBy(function ($shift) {

                return $shift->shiftSlot->work_date
                    . $shift->shiftSlot->start_time;

            });

        $shiftsByDate = $shifts->groupBy(function ($shift) {
            return $shift->shiftSlot->work_date;
        });

        return view('shifts.my', compact('shiftsByDate', 'targetMonth'));
            }
}