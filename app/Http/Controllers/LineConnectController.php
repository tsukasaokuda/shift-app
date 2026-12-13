<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class LineConnectController extends Controller
{
    /**
     * LINEの認証画面へ移動
     */
    public function connect(Request $request)
    {
        $state = Str::random(40);

        // LINEから戻ってきた時に照合するためセッションへ保存
        $request->session()->put('line_login_state', $state);

        $query = http_build_query([
            'response_type' => 'code',
            'client_id' => config('services.line_login.channel_id'),
            'redirect_uri' => config('services.line_login.redirect_uri'),
            'state' => $state,
            'scope' => 'profile openid',

            // リンクした公式アカウントの友だち追加導線
            'bot_prompt' => 'normal',
        ]);

        return redirect(
            'https://access.line.me/oauth2/v2.1/authorize?' . $query
        );
    }

    /**
     * LINE認証後の戻り先
     */
    public function callback(Request $request)
    {
        // LINE側でキャンセルされた場合
        if ($request->filled('error')) {
            return redirect('/dashboard')
                ->with('error', 'LINE連携がキャンセルされました。');
        }

        // stateを取得すると同時にセッションから削除
        $expectedState = $request->session()->pull('line_login_state');

        if (
            !$expectedState ||
            !$request->filled('state') ||
            !hash_equals($expectedState, $request->state)
        ) {
            return redirect('/dashboard')
                ->with('error', 'LINE連携の認証に失敗しました。もう一度お試しください。');
        }

        if (!$request->filled('code')) {
            return redirect('/dashboard')
                ->with('error', 'LINEから認証情報を取得できませんでした。');
        }

        // 認可コードをアクセストークンへ交換
        $tokenResponse = Http::asForm()->post(
            'https://api.line.me/oauth2/v2.1/token',
            [
                'grant_type' => 'authorization_code',
                'code' => $request->code,
                'redirect_uri' => config('services.line_login.redirect_uri'),
                'client_id' => config('services.line_login.channel_id'),
                'client_secret' => config('services.line_login.channel_secret'),
            ]
        );

        if ($tokenResponse->failed()) {
            return redirect('/dashboard')
                ->with('error', 'LINE認証情報の取得に失敗しました。');
        }

        $accessToken = $tokenResponse->json('access_token');

        if (!$accessToken) {
            return redirect('/dashboard')
                ->with('error', 'LINEアクセストークンを取得できませんでした。');
        }

        // LINEサーバーから本人のプロフィールを取得
        $profileResponse = Http::withToken($accessToken)
            ->get('https://api.line.me/v2/profile');

        if ($profileResponse->failed()) {
            return redirect('/dashboard')
                ->with('error', 'LINEプロフィールの取得に失敗しました。');
        }

        $lineUserId = $profileResponse->json('userId');

        if (!$lineUserId) {
            return redirect('/dashboard')
                ->with('error', 'LINE User IDを取得できませんでした。');
        }

        // 他のスタッフに同じLINEアカウントが登録されていないか確認
        $alreadyLinked = User::where('line_user_id', $lineUserId)
            ->where('id', '!=', Auth::id())
            ->exists();

        if ($alreadyLinked) {
            return redirect('/dashboard')
                ->with('error', 'このLINEアカウントは、すでに別のスタッフと連携されています。');
        }

        // 現在Laravelへログインしている本人に紐付ける
        /** @var User $user */
        $user = Auth::user();

        $user->line_user_id = $lineUserId;
        $user->save();

        // LINE連携成功後に確認メッセージを送信
        $channelAccessToken = config('services.line.channel_access_token');

        if ($channelAccessToken) {
            $message =
                "✅ LINE連携が完了しました\n\n" .
                $user->name . "さんのアカウントとシフト管理システムを連携しました。\n\n" .
                "今後、シフト公開時や勤務日前日にこちらへ通知します。\n\n" .
                "「シフト」と送信すると、今月の勤務予定を確認できます。\n\n" .
                "▼ シフト管理画面\n" .
                "https://shift-staff.uwokame.com";

            $response = Http::withToken($channelAccessToken)
                ->post('https://api.line.me/v2/bot/message/push', [
                    'to' => $lineUserId,
                    'messages' => [
                        [
                            'type' => 'text',
                            'text' => $message,
                        ],
                    ],
                ]);

            if ($response->failed()) {
                \Illuminate\Support\Facades\Log::warning(
                    'LINE connection confirmation message failed.',
                    [
                        'user_id' => $user->id,
                        'status' => $response->status(),
                    ]
                );
            }
        }

        return redirect('/dashboard')
            ->with('success', 'LINEとの連携が完了しました！');
        }
}