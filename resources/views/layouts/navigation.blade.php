<nav x-data="{ open: false }" class="border-b border-gray-200 bg-white shadow-sm">

    {{-- メインナビゲーション --}}
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 justify-between">

            {{-- ブランド --}}
            <div class="flex min-w-0 items-center">

                <a
                    href="{{ route('dashboard') }}"
                    class="flex shrink-0 items-center gap-2.5"
                >
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-900 text-sm font-bold text-white">
                        う
                    </div>

                    <div class="leading-tight">
                        <div class="text-sm font-bold text-gray-900">
                            うを亀シフト
                        </div>

                        <div class="text-[10px] font-medium tracking-wide text-gray-400">
                            STAFF SCHEDULE
                        </div>
                    </div>
                </a>


                {{-- PCナビゲーション --}}
                <div class="hidden sm:ml-8 sm:flex sm:h-full sm:items-center sm:gap-1">

                    <a
                        href="{{ route('dashboard') }}"
                        class="{{ request()->routeIs('dashboard')
                            ? 'bg-blue-50 text-blue-700'
                            : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}
                            rounded-lg px-3 py-2 text-sm font-semibold transition"
                    >
                        ホーム
                    </a>

                    <a
                        href="/unavailable"
                        class="{{ request()->is('unavailable')
                            ? 'bg-orange-50 text-orange-700'
                            : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}
                            rounded-lg px-3 py-2 text-sm font-semibold transition"
                    >
                        出勤不可日
                    </a>

                    <a
                        href="/my-shifts"
                        class="{{ request()->is('my-shifts')
                            ? 'bg-blue-50 text-blue-700'
                            : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}
                            rounded-lg px-3 py-2 text-sm font-semibold transition"
                    >
                        自分のシフト
                    </a>


                    @if (Auth::user()?->role === 'admin')

                        <div class="mx-2 h-5 w-px bg-gray-200"></div>

                        <a
                            href="/admin"
                            class="{{ request()->is('admin')
                                ? 'bg-slate-100 text-slate-900'
                                : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}
                                rounded-lg px-3 py-2 text-sm font-semibold transition"
                        >
                            管理画面
                        </a>

                        <a
                            href="{{ route('admin.users.index') }}"
                            class="{{ request()->routeIs('admin.users.*')
                                ? 'bg-slate-100 text-slate-900'
                                : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}
                                rounded-lg px-3 py-2 text-sm font-semibold transition"
                        >
                            スタッフ管理
                        </a>

                    @endif

                </div>

            </div>


            {{-- PCアカウントメニュー --}}
            <div class="hidden sm:ml-6 sm:flex sm:items-center">

                <x-dropdown align="right" width="48">

                    <x-slot name="trigger">

                        <button
                            class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold text-gray-600 transition hover:bg-gray-50 hover:text-gray-900 focus:outline-none"
                        >

                            <div class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-100 text-sm font-bold text-slate-700">
                                {{ mb_substr(Auth::user()->name, 0, 1) }}
                            </div>

                            <span>
                                {{ Auth::user()->name }}
                            </span>

                            <svg
                                class="h-4 w-4 text-gray-400"
                                xmlns="http://www.w3.org/2000/svg"
                                viewBox="0 0 20 20"
                                fill="currentColor"
                            >
                                <path
                                    fill-rule="evenodd"
                                    d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                    clip-rule="evenodd"
                                />
                            </svg>

                        </button>

                    </x-slot>


                    <x-slot name="content">

                        <x-dropdown-link :href="route('profile.edit')">
                            アカウント設定
                        </x-dropdown-link>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link
                                :href="route('logout')"
                                onclick="event.preventDefault(); this.closest('form').submit();"
                            >
                                ログアウト
                            </x-dropdown-link>
                        </form>

                    </x-slot>

                </x-dropdown>

            </div>


            {{-- スマホ ハンバーガー --}}
            <div class="flex items-center sm:hidden">

                <button
                    @click="open = !open"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-xl text-gray-500 transition hover:bg-gray-100 hover:text-gray-700 focus:outline-none"
                    aria-label="メニュー"
                    :aria-expanded="open"
                >

                    {{-- ハンバーガー --}}
                    <svg
                        x-show="!open"
                        class="h-6 w-6"
                        stroke="currentColor"
                        fill="none"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M4 6h16M4 12h16M4 18h16"
                        />
                    </svg>


                    {{-- 閉じる --}}
                    <svg
                        x-show="open"
                        x-cloak
                        class="h-6 w-6"
                        stroke="currentColor"
                        fill="none"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M6 18L18 6M6 6l12 12"
                        />
                    </svg>

                </button>

            </div>

        </div>
    </div>


    {{-- スマホメニュー --}}
    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 -translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 -translate-y-2"
        class="border-t border-gray-100 bg-white sm:hidden"
    >

        {{-- 通常メニュー --}}
        <div class="space-y-1 px-3 py-3">

            {{-- ホーム --}}
            <a
                href="{{ route('dashboard') }}"
                @click="open = false"
                class="{{ request()->routeIs('dashboard')
                    ? 'bg-blue-50 text-blue-700'
                    : 'text-gray-700 hover:bg-gray-50' }}
                    flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition"
            >
                <svg
                    class="h-5 w-5 shrink-0"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="1.8"
                        d="M3 11.5L12 4l9 7.5M5.5 10v9h5v-5h3v5h5v-9"
                    />
                </svg>

                ホーム
            </a>


            {{-- 出勤不可日 --}}
            <a
                href="/unavailable"
                @click="open = false"
                class="{{ request()->is('unavailable')
                    ? 'bg-orange-50 text-orange-700'
                    : 'text-gray-700 hover:bg-gray-50' }}
                    flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition"
            >
                <svg
                    class="h-5 w-5 shrink-0"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="1.8"
                        d="M7 3v3M17 3v3M4 9h16M5 5h14a1 1 0 011 1v14H4V6a1 1 0 011-1z"
                    />
                    <path
                        stroke-linecap="round"
                        stroke-width="1.8"
                        d="M9 13l6 6M15 13l-6 6"
                    />
                </svg>

                出勤不可日
            </a>


            {{-- 自分のシフト --}}
            <a
                href="/my-shifts"
                @click="open = false"
                class="{{ request()->is('my-shifts')
                    ? 'bg-blue-50 text-blue-700'
                    : 'text-gray-700 hover:bg-gray-50' }}
                    flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition"
            >
                <svg
                    class="h-5 w-5 shrink-0"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="1.8"
                        d="M6 3v3M18 3v3M4 8h16M5 5h14a1 1 0 011 1v14H4V6a1 1 0 011-1z"
                    />
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="1.8"
                        d="M8 13l2 2 5-5"
                    />
                </svg>

                自分のシフト
            </a>

        </div>


        {{-- 管理者専用 --}}
        @if (Auth::user()?->role === 'admin')

            <div class="mx-3 border-t border-gray-100"></div>

            <div class="px-4 pb-1 pt-4">
                <p class="text-[11px] font-bold tracking-wider text-gray-400">
                    ADMIN
                </p>
            </div>


            <div class="space-y-1 px-3 pb-3">

                {{-- 管理画面 --}}
                <a
                    href="/admin"
                    @click="open = false"
                    class="{{ request()->is('admin')
                        ? 'bg-slate-100 text-slate-900'
                        : 'text-gray-700 hover:bg-gray-50' }}
                        flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition"
                >
                    <svg
                        class="h-5 w-5 shrink-0"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="1.8"
                            d="M4 5h7v6H4V5zm9 0h7v4h-7V5zM4 13h7v6H4v-6zm9-2h7v8h-7v-8z"
                        />
                    </svg>

                    管理画面
                </a>


                {{-- スタッフ管理 --}}
                <a
                    href="{{ route('admin.users.index') }}"
                    @click="open = false"
                    class="{{ request()->routeIs('admin.users.*')
                        ? 'bg-slate-100 text-slate-900'
                        : 'text-gray-700 hover:bg-gray-50' }}
                        flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition"
                >
                    <svg
                        class="h-5 w-5 shrink-0"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="1.8"
                            d="M16 20v-2a4 4 0 00-4-4H7a4 4 0 00-4 4v2M9.5 10a3 3 0 100-6 3 3 0 000 6zM17 8v6M14 11h6"
                        />
                    </svg>

                    スタッフ管理
                </a>

            </div>

        @endif


        {{-- アカウント --}}
        <div class="border-t border-gray-100 bg-gray-50 px-4 py-4">

            <div class="flex items-center gap-3">

                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white font-bold text-gray-700 ring-1 ring-gray-200">
                    {{ mb_substr(Auth::user()->name, 0, 1) }}
                </div>

                <div class="min-w-0">

                    <div class="truncate text-sm font-bold text-gray-900">
                        {{ Auth::user()->name }}
                    </div>

                    <div class="mt-0.5 truncate text-xs text-gray-500">
                        ID: {{ Auth::user()->login_id }}
                    </div>

                </div>

            </div>


            <div class="mt-3 grid grid-cols-2 gap-2">

                <a
                    href="{{ route('profile.edit') }}"
                    @click="open = false"
                    class="rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-center text-sm font-semibold text-gray-700 transition hover:bg-gray-50"
                >
                    アカウント設定
                </a>


                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <button
                        type="submit"
                        class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-center text-sm font-semibold text-gray-700 transition hover:bg-gray-50"
                    >
                        ログアウト
                    </button>
                </form>

            </div>

        </div>

    </div>

</nav>