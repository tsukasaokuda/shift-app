<section>

    <form method="post" action="{{ route('password.update') }}">
        @csrf
        @method('put')


        {{-- 現在のパスワード --}}
        <div>
            <label
                for="update_password_current_password"
                class="mb-1.5 block text-sm font-bold text-gray-700"
            >
                現在のパスワード
            </label>

            <input
                id="update_password_current_password"
                name="current_password"
                type="password"
                autocomplete="current-password"
                class="block w-full rounded-lg border-gray-300 bg-white text-base shadow-sm focus:border-blue-400 focus:ring-blue-400"
            >

            <x-input-error
                :messages="$errors->updatePassword->get('current_password')"
                class="mt-2"
            />
        </div>


        {{-- 新しいパスワード --}}
        <div class="mt-5">
            <label
                for="update_password_password"
                class="mb-1.5 block text-sm font-bold text-gray-700"
            >
                新しいパスワード
            </label>

            <input
                id="update_password_password"
                name="password"
                type="password"
                autocomplete="new-password"
                class="block w-full rounded-lg border-gray-300 bg-white text-base shadow-sm focus:border-blue-400 focus:ring-blue-400"
            >

            <x-input-error
                :messages="$errors->updatePassword->get('password')"
                class="mt-2"
            />

            <p class="mt-1.5 text-xs leading-relaxed text-gray-400">
                他のサービスで使用していないパスワードを設定してください。
            </p>
        </div>


        {{-- 新しいパスワード確認 --}}
        <div class="mt-5">
            <label
                for="update_password_password_confirmation"
                class="mb-1.5 block text-sm font-bold text-gray-700"
            >
                新しいパスワード（確認）
            </label>

            <input
                id="update_password_password_confirmation"
                name="password_confirmation"
                type="password"
                autocomplete="new-password"
                class="block w-full rounded-lg border-gray-300 bg-white text-base shadow-sm focus:border-blue-400 focus:ring-blue-400"
            >

            <x-input-error
                :messages="$errors->updatePassword->get('password_confirmation')"
                class="mt-2"
            />
        </div>


        {{-- 保存 --}}
        <div class="mt-6 flex items-center gap-4">

            <button
                type="submit"
                class="rounded-lg bg-slate-800 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-400 focus:ring-offset-2"
            >
                パスワードを変更
            </button>


            @if (session('status') === 'password-updated')

                <div
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="flex items-center gap-1.5 text-sm font-semibold text-green-600"
                >
                    <span>✓</span>
                    変更しました
                </div>

            @endif

        </div>

    </form>

</section>