<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Illuminate\Validation\Rule;

class AdminUserController extends Controller
{
    /**
     * スタッフ一覧・登録画面
     */
    public function index(): View
    {
        $users = User::orderBy('name')->get();

        return view('admin.users.index', compact('users'));
    }

    /**
     * 新しいスタッフを登録
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
            ],
            'login_id' => [
                'required',
                'string',
                'max:50',
                'regex:/\A[a-zA-Z0-9_-]+\z/',
                'unique:users,login_id',
            ],
            'password' => [
                'required',
                'confirmed',
                Password::defaults(),
            ],
        ], [
            'login_id.regex' => 'スタッフIDは半角英数字・ハイフン・アンダーバーのみ使用できます。',
            'login_id.unique' => 'このスタッフIDはすでに使用されています。',
        ]);

        User::create([
            'name' => $validated['name'],
            'login_id' => strtolower($validated['login_id']),
            'password' => Hash::make($validated['password']),
            'role' => 'staff',
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('status', 'スタッフを登録しました。');
    }

    /**
     * スタッフ情報を更新
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
            ],
            'login_id' => [
                'required',
                'string',
                'max:50',
                'regex:/\A[a-zA-Z0-9_-]+\z/',
                Rule::unique('users', 'login_id')->ignore($user->id),
            ],
            'password' => [
                'nullable',
                'confirmed',
                Password::defaults(),
            ],
        ], [
            'login_id.regex' => 'スタッフIDは半角英数字・ハイフン・アンダーバーのみ使用できます。',
            'login_id.unique' => 'このスタッフIDはすでに使用されています。',
        ]);

        $user->name = $validated['name'];
        $user->login_id = strtolower($validated['login_id']);

        // パスワードが入力された場合だけ変更
        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        return redirect()
            ->route('admin.users.index')
            ->with('status', 'スタッフ情報を更新しました。');
    }


    /**
     * LINE連携を解除
     */
    public function disconnectLine(User $user): RedirectResponse
    {
        if (! $user->line_user_id) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', 'このアカウントはLINE連携されていません。');
        }

        $user->line_user_id = null;
        $user->save();

        return redirect()
            ->route('admin.users.index')
            ->with('status', $user->name . 'さんのLINE連携を解除しました。');
    }

    /**
     * スタッフを削除
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        // 管理者アカウントはこの画面から削除させない
        if ($user->role === 'admin') {
            return redirect()
                ->route('admin.users.index')
                ->with('error', '管理者アカウントは削除できません。');
        }

        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('status', 'スタッフを削除しました。');
    }
}