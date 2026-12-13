<?php

namespace App\Console\Commands;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendUnavailableDateReminders extends Command
{
    protected $signature = 'shifts:send-unavailable-date-reminders
                            {--dry-run : LINEを送信せず内容だけ確認する}';

    protected $description = '翌月の出勤不可日登録をLINEで案内する';

    public function handle()
    {
        // 1. 対象月と登録期限を計算する
        $today = Carbon::today();

        $targetMonth = $today->copy()
            ->startOfMonth()
            ->addMonth();

        $deadline = $today->copy()->day(25);

        $monthLabel = $targetMonth->format('Y年n月');

        $deadlineLabel = $deadline
            ->locale('ja')
            ->isoFormat('M月D日（ddd）');

        // 2. 通知メッセージを作成する
        $message =
            "📅 出勤不可日登録のお願い\n\n" .
            "{$monthLabel}のシフト作成時期になりました。\n\n" .
            "{$deadlineLabel}までに、出勤できない日を登録してください。\n\n" .
            "すでに登録済みの方も、変更や登録漏れがないかご確認ください。\n\n" .
            "▼ 出勤不可日の登録はこちら\n" .
            rtrim(config('app.url'), '/') . "/unavailable\n\n" .
            "ご協力よろしくお願いします。";

        // 3. LINE連携済みスタッフを取得する
        $users = User::where('role', 'staff')
            ->whereNotNull('line_user_id')
            ->where('line_user_id', '!=', '')
            ->get();

        // 4. 確認モードでは実際に送信しない
        if ($this->option('dry-run')) {
            $this->info('確認モード：LINEは送信しません。');
            $this->info('配信対象：' . $users->count() . '人');
            $this->line($message);

            return Command::SUCCESS;
        }

        // 5. 配信対象がいなければ終了する
        if ($users->isEmpty()) {
            $this->info('LINE連携済みスタッフはいません。');

            return Command::SUCCESS;
        }

        // 6. LINE送信の準備
        $token = config('services.line.channel_access_token');

        if (empty($token)) {
            $this->error('LINEアクセストークンが設定されていません。');

            return Command::FAILURE;
        }

        $sentCount = 0;
        $failedCount = 0;

        // 7. スタッフごとにLINEを送信する
        foreach ($users as $user) {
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

                    Log::warning('出勤不可日登録リマインドの送信に失敗しました。', [
                        'user_id' => $user->id,
                        'target_month' => $targetMonth->format('Y-m'),
                        'http_status' => $response->status(),
                    ]);
                }
            } catch (\Exception $e) {
                $failedCount++;

                Log::error('出勤不可日登録リマインドで通信例外が発生しました。', [
                    'user_id' => $user->id,
                    'target_month' => $targetMonth->format('Y-m'),
                    'exception' => get_class($e),
                ]);
            }
        }

        // 8. 実行結果を表示する
        $this->info("LINE送信成功：{$sentCount}人");

        if ($failedCount > 0) {
            $this->error("LINE送信失敗：{$failedCount}人");

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}