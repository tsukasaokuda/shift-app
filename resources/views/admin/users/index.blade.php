<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-bold text-gray-900">
            スタッフ管理
        </h2>
    </x-slot>

    <div class="py-5 sm:py-10">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">

            {{-- メッセージ --}}
            @if (session('status'))
                <div class="mb-4 rounded-xl border border-green-100 bg-green-50 px-4 py-3 text-sm font-semibold text-green-700">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mb-4 rounded-xl border border-red-100 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">
                    {{ session('error') }}
                </div>
            @endif


            {{-- 新規スタッフ登録 --}}
            <section class="rounded-2xl border border-gray-200 bg-white shadow-sm">
                <div class="px-4 py-5 sm:px-6 sm:py-6">

                    <div class="mb-5">
                        <p class="text-xs font-medium text-gray-500">
                            ADD STAFF
                        </p>

                        <h3 class="mt-0.5 text-lg font-bold text-gray-900">
                            新規スタッフ登録
                        </h3>

                        <p class="mt-1 text-sm leading-relaxed text-gray-500">
                            スタッフ本人がログインするためのアカウントを作成します。
                        </p>
                    </div>


                    <form method="POST" action="{{ route('admin.users.store') }}">
                        @csrf

                        {{-- 名前 --}}
                        <div>
                            <label
                                for="name"
                                class="mb-1.5 block text-sm font-bold text-gray-700"
                            >
                                名前
                            </label>

                            <input
                                id="name"
                                name="name"
                                type="text"
                                value="{{ old('name') }}"
                                required
                                class="block w-full rounded-lg border-gray-300 bg-white text-base shadow-sm focus:border-blue-400 focus:ring-blue-400"
                                placeholder="例：山田 太郎"
                            >

                            <x-input-error
                                :messages="$errors->get('name')"
                                class="mt-2"
                            />
                        </div>


                        {{-- スタッフID --}}
                        <div class="mt-4">
                            <label
                                for="login_id"
                                class="mb-1.5 block text-sm font-bold text-gray-700"
                            >
                                スタッフID
                            </label>

                            <input
                                id="login_id"
                                name="login_id"
                                type="text"
                                value="{{ old('login_id') }}"
                                required
                                autocomplete="off"
                                class="block w-full rounded-lg border-gray-300 bg-white text-base shadow-sm focus:border-blue-400 focus:ring-blue-400"
                                placeholder="例：yamada01"
                            >

                            <x-input-error
                                :messages="$errors->get('login_id')"
                                class="mt-2"
                            />

                            <p class="mt-1.5 text-xs leading-relaxed text-gray-400">
                                半角英数字・ハイフン・アンダーバーが使用できます。
                            </p>
                        </div>


                        {{-- パスワード --}}
                        <div class="mt-4 grid gap-4 sm:grid-cols-2">

                            <div>
                                <label
                                    for="password"
                                    class="mb-1.5 block text-sm font-bold text-gray-700"
                                >
                                    初期パスワード
                                </label>

                                <input
                                    id="password"
                                    name="password"
                                    type="password"
                                    required
                                    autocomplete="new-password"
                                    class="block w-full rounded-lg border-gray-300 bg-white text-base shadow-sm focus:border-blue-400 focus:ring-blue-400"
                                >

                                <x-input-error
                                    :messages="$errors->get('password')"
                                    class="mt-2"
                                />
                            </div>


                            <div>
                                <label
                                    for="password_confirmation"
                                    class="mb-1.5 block text-sm font-bold text-gray-700"
                                >
                                    初期パスワード（確認）
                                </label>

                                <input
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    type="password"
                                    required
                                    autocomplete="new-password"
                                    class="block w-full rounded-lg border-gray-300 bg-white text-base shadow-sm focus:border-blue-400 focus:ring-blue-400"
                                >
                            </div>

                        </div>


                        <button
                            type="submit"
                            class="mt-6 w-full rounded-lg bg-slate-800 px-4 py-3 text-sm font-bold text-white transition hover:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-400 focus:ring-offset-2"
                        >
                            スタッフを登録
                        </button>

                    </form>

                </div>
            </section>


            {{-- 登録済みスタッフ --}}
            <section class="mt-5 rounded-2xl border border-gray-200 bg-white shadow-sm">
                <div class="px-4 py-5 sm:px-6 sm:py-6">

                    <div class="mb-4 flex items-end justify-between gap-4">

                        <div>
                            <p class="text-xs font-medium text-gray-500">
                                STAFF MEMBERS
                            </p>

                            <h3 class="mt-0.5 text-lg font-bold text-gray-900">
                                登録済みスタッフ
                            </h3>

                            <p class="mt-1 text-sm text-gray-500">
                                アカウント情報とLINE連携を管理します。
                            </p>
                        </div>

                        <span class="shrink-0 rounded-full bg-gray-100 px-3 py-1 text-xs font-bold text-gray-600">
                            {{ $users->where('role', 'staff')->count() }}名
                        </span>

                    </div>


                    <div class="space-y-3">

                        @foreach ($users as $user)

                            <div
                                x-data="{ editing: false }"
                                class="rounded-xl border border-gray-200 bg-white"
                            >

                                {{-- 通常表示 --}}
                                <div class="p-4">

                                    <div class="flex items-start justify-between gap-3">

                                        {{-- ユーザー情報 --}}
                                        <div class="min-w-0">

                                            <div class="flex flex-wrap items-center gap-2">

                                                <span class="font-bold text-gray-900">
                                                    {{ $user->name }}
                                                </span>

                                                @if ($user->role === 'admin')

                                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-bold text-slate-600">
                                                        管理者
                                                    </span>

                                                @else

                                                    <span class="rounded-full bg-blue-50 px-2 py-0.5 text-[11px] font-bold text-blue-600">
                                                        スタッフ
                                                    </span>

                                                @endif

                                            </div>


                                            <div class="mt-1 text-sm text-gray-500">
                                                ID：
                                                <span class="font-medium text-gray-700">
                                                    {{ $user->login_id }}
                                                </span>
                                            </div>

                                        </div>


                                        {{-- 編集 --}}
                                        <button
                                            type="button"
                                            @click="editing = !editing"
                                            class="shrink-0 rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-bold text-gray-600 transition hover:bg-gray-50"
                                        >
                                            <span x-show="!editing">
                                                編集
                                            </span>

                                            <span x-show="editing" x-cloak>
                                                閉じる
                                            </span>
                                        </button>

                                    </div>


                                    {{-- LINE状態 --}}
                                    <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-gray-100 pt-3">

                                        @if ($user->line_user_id)

                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-green-50 px-2.5 py-1 text-xs font-bold text-green-700">
                                                <span class="h-2 w-2 rounded-full bg-green-500"></span>
                                                LINE連携済み
                                            </span>


                                            <form
                                                method="POST"
                                                action="{{ route('admin.users.line.disconnect', $user) }}"
                                                onsubmit="return confirm('{{ $user->name }}さんのLINE連携を解除しますか？\n\n解除するとシフト公開通知や勤務日前日の通知が届かなくなります。');"
                                            >
                                                @csrf
                                                @method('DELETE')

                                                <button
                                                    type="submit"
                                                    class="rounded-lg border border-red-200 bg-white px-2.5 py-1.5 text-xs font-bold text-red-600 transition hover:bg-red-50"
                                                >
                                                    LINE連携解除
                                                </button>

                                            </form>

                                        @else

                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-bold text-gray-500">
                                                <span class="h-2 w-2 rounded-full bg-gray-300"></span>
                                                LINE未連携
                                            </span>

                                        @endif

                                    </div>

                                </div>


                                {{-- 編集フォーム --}}
                                <div
                                    x-show="editing"
                                    x-cloak
                                    class="border-t border-gray-100 bg-gray-50 p-4"
                                >

                                    <div class="mb-4">
                                        <p class="text-xs font-medium text-gray-500">
                                            EDIT ACCOUNT
                                        </p>

                                        <h4 class="mt-0.5 text-sm font-bold text-gray-900">
                                            アカウント情報を編集
                                        </h4>
                                    </div>


                                    <form
                                        method="POST"
                                        action="{{ route('admin.users.update', $user) }}"
                                    >
                                        @csrf
                                        @method('PATCH')


                                        {{-- 名前 --}}
                                        <div>
                                            <label
                                                for="edit_name_{{ $user->id }}"
                                                class="mb-1.5 block text-sm font-bold text-gray-700"
                                            >
                                                名前
                                            </label>

                                            <input
                                                id="edit_name_{{ $user->id }}"
                                                name="name"
                                                type="text"
                                                value="{{ $user->name }}"
                                                required
                                                class="block w-full rounded-lg border-gray-300 bg-white text-base shadow-sm focus:border-blue-400 focus:ring-blue-400"
                                            >
                                        </div>


                                        {{-- スタッフID --}}
                                        <div class="mt-4">
                                            <label
                                                for="edit_login_id_{{ $user->id }}"
                                                class="mb-1.5 block text-sm font-bold text-gray-700"
                                            >
                                                スタッフID
                                            </label>

                                            <input
                                                id="edit_login_id_{{ $user->id }}"
                                                name="login_id"
                                                type="text"
                                                value="{{ $user->login_id }}"
                                                required
                                                autocomplete="off"
                                                class="block w-full rounded-lg border-gray-300 bg-white text-base shadow-sm focus:border-blue-400 focus:ring-blue-400"
                                            >

                                            <p class="mt-1.5 text-xs text-gray-400">
                                                半角英数字・ハイフン・アンダーバーが使用できます。
                                            </p>
                                        </div>


                                        {{-- パスワード --}}
                                        <div class="mt-4 rounded-xl border border-gray-200 bg-white p-3">

                                            <p class="text-sm font-bold text-gray-700">
                                                パスワード変更
                                            </p>

                                            <p class="mt-1 text-xs leading-relaxed text-gray-400">
                                                変更しない場合は、2つとも空欄のまま保存してください。
                                            </p>


                                            <div class="mt-3 grid gap-3 sm:grid-cols-2">

                                                <div>
                                                    <label
                                                        for="edit_password_{{ $user->id }}"
                                                        class="mb-1.5 block text-xs font-bold text-gray-600"
                                                    >
                                                        新しいパスワード
                                                    </label>

                                                    <input
                                                        id="edit_password_{{ $user->id }}"
                                                        name="password"
                                                        type="password"
                                                        autocomplete="new-password"
                                                        class="block w-full rounded-lg border-gray-300 bg-white text-base shadow-sm focus:border-blue-400 focus:ring-blue-400"
                                                    >
                                                </div>


                                                <div>
                                                    <label
                                                        for="edit_password_confirmation_{{ $user->id }}"
                                                        class="mb-1.5 block text-xs font-bold text-gray-600"
                                                    >
                                                        新しいパスワード（確認）
                                                    </label>

                                                    <input
                                                        id="edit_password_confirmation_{{ $user->id }}"
                                                        name="password_confirmation"
                                                        type="password"
                                                        autocomplete="new-password"
                                                        class="block w-full rounded-lg border-gray-300 bg-white text-base shadow-sm focus:border-blue-400 focus:ring-blue-400"
                                                    >
                                                </div>

                                            </div>

                                        </div>


                                        {{-- 保存 --}}
                                        <div class="mt-4 flex gap-2">

                                            <button
                                                type="submit"
                                                class="flex-1 rounded-lg bg-slate-800 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-slate-700"
                                            >
                                                変更を保存
                                            </button>

                                            <button
                                                type="button"
                                                @click="editing = false"
                                                class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-bold text-gray-600 transition hover:bg-gray-50"
                                            >
                                                キャンセル
                                            </button>

                                        </div>

                                    </form>


                                    {{-- アカウント削除 --}}
                                    @if ($user->role !== 'admin')

                                        <div class="mt-5 border-t border-gray-200 pt-4">

                                            <p class="mb-2 text-xs font-bold text-red-600">
                                                アカウント削除
                                            </p>

                                            <form
                                                method="POST"
                                                action="{{ route('admin.users.destroy', $user) }}"
                                                onsubmit="return confirm('{{ $user->name }}さんを削除しますか？\n\n関連するシフトや出勤不可日のデータも削除されます。');"
                                            >
                                                @csrf
                                                @method('DELETE')

                                                <button
                                                    type="submit"
                                                    class="rounded-lg border border-red-200 bg-white px-3 py-2 text-xs font-bold text-red-600 transition hover:bg-red-50"
                                                >
                                                    スタッフを削除
                                                </button>

                                            </form>

                                        </div>

                                    @else

                                        <div class="mt-5 border-t border-gray-200 pt-4">
                                            <p class="text-xs text-gray-400">
                                                管理者アカウントはこの画面から削除できません。
                                            </p>
                                        </div>

                                    @endif

                                </div>

                            </div>

                        @endforeach

                    </div>

                </div>
            </section>


            {{-- 注意 --}}
            <div class="mt-4 rounded-xl bg-amber-50 px-4 py-3">
                <p class="text-xs leading-relaxed text-amber-800">
                    LINE連携を解除すると通知が届かなくなります。再度連携すれば、新しいLINEアカウントでも通知を受け取れます。
                </p>
            </div>

        </div>
    </div>
</x-app-layout>