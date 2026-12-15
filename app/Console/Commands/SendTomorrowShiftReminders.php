<?php

namespace App\Console\Commands;

use App\Models\Shift;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendTomorrowShiftReminders extends Command
{
    protected $signature = 'shifts:send-tomorrow-reminders';

    protected $description = '明日のシフト対象者へLINE通知を送信する';

    public function handle()
    {
        $tomorrowDate = Carbon::tomorrow();
        $tomorrow = $tomorrowDate->toDateString();

        $shifts = Shift::with(['user', 'shiftSlot'])
            ->whereHas('shiftSlot', function ($query) use ($tomorrow) {
                $query
                    ->where('work_date', $tomorrow)
                    ->whereIn('status', ['published', 'locked']);
            })
            ->get()
            ->sortBy(function ($shift) {
                return $shift->shiftSlot->shift_type === 'lunch' ? 1 : 2;
            })
            ->groupBy('user_id');

        $shifts = $shifts->filter(function ($userShifts) {
            $user = $userShifts->first()->user;

            return $user
                && $user->role === 'staff'
                && !empty($user->line_user_id);
        });

        if ($shifts->isEmpty()) {
            $this->info('明日のLINE通知対象者はいません。');

            return Command::SUCCESS;
        }

        $token = config('services.line.channel_access_token');

        if (empty($token)) {
            $this->error('LINEアクセストークンが設定されていません。');

            return Command::FAILURE;
        }

        $dateText = $tomorrowDate->locale('ja')->isoFormat('M/D（ddd）');

        $sentCount = 0;
        $failedCount = 0;

        foreach ($shifts as $userShifts) {
            $user = $userShifts->first()->user;

            $message =
                "明日のシフトのお知らせです\n\n" .
                $dateText . "\n\n";

            foreach ($userShifts as $shift) {
                $slot = $shift->shiftSlot;

                $message .= $slot->shift_type === 'lunch'
                    ? "ランチ"
                    : "夜営業";

                $message .= "\n";
            }

            $message .=
                "\nよろしくお願いします😊\n\n" .
                "▼ シフトの確認はこちら\n" .
                config('app.url');

            try {
                $response = Http::withToken($token)
                    ->timeout(10)
                    ->post('https://api.line.me/v2/bot/message/push', [
                        'to' => $user->line_user_id,
                        'messages' => [
                            [
                                'type' => 'text',
                                'text' => $message,
                            ],
                        ],
                    ]);

                if ($response->successful()) {
                    $sentCount++;
                } else {
                    $failedCount++;

                    Log::warning('前日勤務通知の送信に失敗しました。', [
                        'user_id' => $user->id,
                        'work_date' => $tomorrow,
                        'http_status' => $response->status(),
                    ]);
                }
            } catch (\Exception $e) {
                $failedCount++;

                Log::error('前日勤務通知で通信例外が発生しました。', [
                    'user_id' => $user->id,
                    'work_date' => $tomorrow,
                    'exception' => get_class($e),
                ]);
            }
        }

        $this->info("LINE送信成功：{$sentCount}人");

        if ($failedCount > 0) {
            $this->error("LINE送信失敗：{$failedCount}人");

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
