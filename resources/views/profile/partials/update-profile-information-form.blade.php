<section>

    <form method="post" action="{{ route('profile.update') }}">
        @csrf
        @method('patch')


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
                value="{{ old('name', $user->name) }}"
                required
                autofocus
                autocomplete="name"
                class="block w-full rounded-lg border-gray-300 bg-white text-base shadow-sm focus:border-blue-400 focus:ring-blue-400"
            >

            <x-input-error
                class="mt-2"
                :messages="$errors->get('name')"
            />
        </div>


        {{-- スタッフID --}}
        <div class="mt-5">

            <label class="mb-1.5 block text-sm font-bold text-gray-700">
                スタッフID
            </label>

            <div class="flex items-center justify-between gap-3 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5">

                <span class="font-medium text-gray-800">
                    {{ $user->login_id }}
                </span>

                <span class="shrink-0 rounded-full bg-gray-200 px-2 py-0.5 text-[11px] font-bold text-gray-500">
                    変更不可
                </span>

            </div>

            <p class="mt-1.5 text-xs leading-relaxed text-gray-400">
                スタッフIDを変更する場合は管理者に連絡してください。
            </p>

        </div>


        {{-- 保存 --}}
        <div class="mt-6 flex items-center gap-4">

            <button
                type="submit"
                class="rounded-lg bg-slate-800 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-400 focus:ring-offset-2"
            >
                変更を保存
            </button>


            @if (session('status') === 'profile-updated')

                <div
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="flex items-center gap-1.5 text-sm font-semibold text-green-600"
                >
                    <span>✓</span>
                    保存しました
                </div>

            @endif

        </div>

    </form>

</section>