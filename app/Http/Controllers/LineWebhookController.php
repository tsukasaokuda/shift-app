<?php

namespace App\Http\Controllers;

use App\Models\Shift;
use App\Models\ShiftSlot;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class LineWebhookController extends Controller
{
    public function handle(Request $request)
    {
        // LINEから送られてきた署名を取得
        $signature = $request->header('X-Line-Signature');

        // リクエスト本文を加工せず、そのまま取得
        $body = $request->getContent();

        // Messaging APIのChannel Secretを取得
        $channelSecret = config('services.line.channel_secret');

        // 署名またはChannel Secretがなければ拒否
        if (! $signature || ! $channelSecret) {
            Log::warning('LINE webhook signature or channel secret is missing.');

            return response()->json([
                'message' => 'Unauthorized',
            ], 401);
        }

        // 受信した本文から正しい署名を生成
        $expectedSignature = base64_encode(
            hash_hmac('sha256', $body, $channelSecret, true)
        );

        // LINEから送られた署名と比較
        if (! hash_equals($expectedSignature, $signature)) {
            Log::warning('Invalid LINE webhook signature.');

            return response()->json([
                'message' => 'Unauthorized',
            ], 401);
        }

        // 署名検証成功後にJSONを扱う
        $data = $request->json()->all();

        Log::info('LINE webhook received.', [
            'event_count' => count($data['events'] ?? []),
        ]);

        foreach ($data['events'] ?? [] as $event) {

            // テキストメッセージ以外は無視
            if (
                ($event['type'] ?? null) !== 'message' ||
                ($event['message']['type'] ?? null) !== 'text'
            ) {
                continue;
            }

            $text = trim($event['message']['text'] ?? '');

            // 「シフト」以外のメッセージには反応しない
            if ($text !== 'シフト') {
                continue;
            }

            $lineUserId = $event['source']['userId'] ?? null;
            $replyToken = $event['replyToken'] ?? null;

            if (! $lineUserId || ! $replyToken) {
                continue;
            }

            // LINE User IDからスタッフを特定
            $user = User::where('line_user_id', $lineUserId)->first();

            if (! $user) {
                $this->replyMessage(
                    $replyToken,
                    "LINE連携されているスタッフ情報が見つかりませんでした。\nシフト管理画面からLINE連携を行ってください。"
                );

                continue;
            }

            // 今月
            $now = Carbon::now();
            $startOfMonth = $now->copy()->startOfMonth()->toDateString();
            $endOfMonth = $now->copy()->endOfMonth()->toDateString();

            // 店舗全体のシフト公開状態を取得
            $monthStatuses = ShiftSlot::whereBetween(
                'work_date',
                [$startOfMonth, $endOfMonth]
            )
                ->distinct()
                ->pluck('status');

            $monthLabel = $now->format('Y年n月');
            $appUrl = config('app.url');

            $message = "📅 {$monthLabel}のシフト\n\n";

            // 未生成・未公開の場合
            if (
                !$monthStatuses->contains('published') &&
                !$monthStatuses->contains('locked')
            ) {
                $message .=
                    "今月のシフトはまだ公開されていません。\n\n" .
                    "公開までお待ちください。\n\n" .
                    "▼ シフト管理画面\n" .
                    $appUrl;

                $this->replyMessage($replyToken, $message);

                continue;
            }

            // 月全体の公開状態を判定
            $isFullyLocked =
                $monthStatuses->count() === 1 &&
                $monthStatuses->contains('locked');

            $isFullyPublished =
                $monthStatuses->count() === 1 &&
                $monthStatuses->contains('published');

            if ($isFullyLocked) {
                $message .= "【正式確定】\n\n";
            } elseif ($isFullyPublished) {
                $message .= "【仮公開】\n\n";
            } else {
                $message .= "【一部未確定】\n\n";
            }

            // 本人の公開済み・確定済みシフトを取得
            $shifts = Shift::with('shiftSlot')
                ->where('user_id', $user->id)
                ->whereHas('shiftSlot', function ($query) use ($startOfMonth, $endOfMonth) {
                    $query
                        ->whereBetween('work_date', [$startOfMonth, $endOfMonth])
                        ->whereIn('status', ['published', 'locked']);
                })
                ->get()
                ->sortBy(function ($shift) {
                    $typeOrder = $shift->shiftSlot->shift_type === 'lunch' ? 1 : 2;

                    return $shift->shiftSlot->work_date . '-' . $typeOrder;
                });

            // 本人の勤務予定がない場合
            if ($shifts->isEmpty()) {
                if ($isFullyLocked) {
                    $message .= "今月の勤務予定はありません。\n";
                } else {
                    $message .= "現時点で公開されている勤務予定はありません。\n";
                }
            } else {
                foreach ($shifts as $shift) {
                    $slot = $shift->shiftSlot;
                    $date = Carbon::parse($slot->work_date);

                    $shiftType = $slot->shift_type === 'lunch'
                        ? 'ランチ'
                        : '夜営業';

                    $message .=
                        $date->locale('ja')->isoFormat('M/D（ddd）') .
                        ' ' .
                        $shiftType;

                    // 状態が混在する場合は勤務枠ごとに明記
                    if (!$isFullyLocked && !$isFullyPublished) {
                        $message .= $slot->status === 'locked'
                            ? '【確定】'
                            : '【仮公開】';
                    }

                    $message .= "\n";
                }
            }

            $message .= "\n勤務枠：" . $shifts->count() . "回\n";

            if (!$isFullyLocked) {
                $message .=
                    "\n月全体のシフトはまだ正式確定していません。\n" .
                    "勤務予定をご確認ください。\n";
            }

            $message .=
                "\n▼ シフト管理画面\n" .
                $appUrl;

            $this->replyMessage($replyToken, $message);
        }

        return response()->json([
            'status' => 'ok',
        ]);
    }


    /**
     * LINEのReply APIでメッセージを返信
     */

    private function replyMessage(string $replyToken, string $message): void
    {
        $token = config('services.line.channel_access_token');

        if (!$token) {
            Log::warning('LINE channel access token is missing.');

            return;
        }

        try {
            $response = Http::withToken($token)
                ->timeout(10)
                ->post('https://api.line.me/v2/bot/message/reply', [
                    'replyToken' => $replyToken,
                    'messages' => [
                        [
                            'type' => 'text',
                            'text' => $message,
                        ],
                    ],
                ]);

            if (!$response->successful()) {
                Log::warning('LINE reply failed.', [
                    'status' => $response->status(),
                ]);
            }
        } catch (\Exception $e) {
            Log::error('LINE reply connection error.', [
                'exception' => get_class($e),
            ]);
        }
    }
}