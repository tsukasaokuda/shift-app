<x-app-layout>
    <x-slot name="header">
            <h2 class="mt-0.5 text-xl font-bold text-gray-900">
                ダッシュボード
            </h2>
    </x-slot>

    <div class="py-5 sm:py-10">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- メッセージ --}}
            @if (session('success'))
                <div class="mb-4 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">
                    {{ session('error') }}
                </div>
            @endif


            {{-- 次回勤務 --}}
            <section class="overflow-hidden rounded-2xl border border-blue-100 bg-blue-50 shadow-sm">
                <div class="border-l-4 border-blue-500 px-5 py-5 sm:px-6 sm:py-6">

                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <p class="text-sm font-semibold text-blue-700">
                                次回勤務
                            </p>

                            @if ($nextShift)
                                <div class="mt-2 flex items-end gap-2">
                                    <span class="text-3xl sm:text-4xl font-bold tracking-tight text-gray-900">
                                        {{ \Carbon\Carbon::parse($nextShift->shiftSlot->work_date)->format('n/j') }}
                                    </span>

                                    <span class="pb-1 text-base font-semibold text-gray-600">
                                        （{{ ['日','月','火','水','木','金','土'][\Carbon\Carbon::parse($nextShift->shiftSlot->work_date)->dayOfWeek] }}）
                                    </span>
                                </div>
                            @else
                                <p class="mt-2 text-base font-medium text-gray-600">
                                    今後の勤務予定はありません。
                                </p>
                            @endif
                        </div>

                        @if ($nextShift)
                            <div class="shrink-0 rounded-full bg-white px-4 py-2 text-sm font-bold text-blue-700 shadow-sm ring-1 ring-blue-100">
                                {{ $nextShift->shiftSlot->shift_type === 'lunch' ? '昼営業' : '夜営業' }}
                            </div>
                        @endif
                    </div>

                </div>
            </section>


            {{-- サマリー --}}
            <div class="mt-4 grid grid-cols-2 gap-3 sm:gap-4">

                {{-- 今月の勤務回数 --}}
                <section class="rounded-2xl border border-emerald-100 bg-emerald-50 shadow-sm">
                    <div class="border-l-4 border-emerald-500 px-4 py-4 sm:px-5 sm:py-5">
                        <p class="text-xs sm:text-sm font-semibold text-emerald-700">
                            今月の勤務
                        </p>

                        <div class="mt-2 flex items-end gap-1">
                            <span class="text-3xl sm:text-4xl font-bold tracking-tight text-gray-900">
                                {{ $monthlyShiftCount }}
                            </span>
                            <span class="pb-1 text-sm font-semibold text-gray-600">
                                回
                            </span>
                        </div>
                    </div>
                </section>


                {{-- 出勤不可日 --}}
                <a
                    href="/unavailable"
                    class="group rounded-2xl border border-orange-100 bg-orange-50 shadow-sm transition hover:bg-orange-100 focus:outline-none focus:ring-2 focus:ring-orange-400 focus:ring-offset-2"
                >
                    <div class="h-full border-l-4 border-orange-400 px-4 py-4 sm:px-5 sm:py-5">
                        <p class="text-xs sm:text-sm font-semibold text-orange-700">
                            出勤不可日
                        </p>

                        <div class="mt-2 flex items-center justify-between gap-2">
                            <span class="text-base sm:text-lg font-bold text-gray-900">
                                登録・確認
                            </span>

                            <span class="text-xl text-orange-500 transition group-hover:translate-x-1">
                                →
                            </span>
                        </div>
                    </div>
                </a>

            </div>


            {{-- 今月のシフト --}}
            <section class="mt-4 rounded-2xl border border-gray-200 bg-white shadow-sm">
                <div class="px-5 py-5 sm:px-6 sm:py-6">

                    <div class="mb-4 flex items-center justify-between">
                        <div>
                            <p class="text-xs font-medium text-gray-500">
                                SCHEDULE
                            </p>
                            <h3 class="mt-0.5 text-lg font-bold text-gray-900">
                                今月のシフト
                            </h3>
                        </div>

                        <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">
                            {{ $monthlyShiftCount }}回
                        </span>
                    </div>

                    <div class="divide-y divide-gray-100">
                        @forelse ($monthlyShifts as $shift)
                            <div class="flex items-center justify-between py-3.5 first:pt-0 last:pb-0">

                                <div class="font-semibold text-gray-800">
                                    {{ \Carbon\Carbon::parse($shift->shiftSlot->work_date)->format('n/j') }}
                                    <span class="ml-1 text-sm font-medium text-gray-500">
                                        （{{ ['日','月','火','水','木','金','土'][\Carbon\Carbon::parse($shift->shiftSlot->work_date)->dayOfWeek] }}）
                                    </span>
                                </div>

                                @if ($shift->shiftSlot->shift_type === 'lunch')
                                    <span class="rounded-full bg-sky-50 px-3 py-1 text-xs font-bold text-sky-700 ring-1 ring-sky-100">
                                        昼
                                    </span>
                                @else
                                    <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-bold text-indigo-700 ring-1 ring-indigo-100">
                                        夜
                                    </span>
                                @endif

                            </div>
                        @empty
                            <div class="py-6 text-center">
                                <p class="text-sm text-gray-500">
                                    今月のシフトはありません。
                                </p>
                            </div>
                        @endforelse
                    </div>

                </div>
            </section>


            {{-- LINE通知 --}}
            <section class="mt-4 rounded-2xl border border-green-100 bg-green-50 shadow-sm">
                <div class="border-l-4 border-green-500 px-5 py-5 sm:px-6">

                    <div class="flex items-center justify-between gap-4">

                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-green-700">
                                LINE
                            </p>

                            <h3 class="mt-0.5 text-base font-bold text-gray-900">
                                LINE通知
                            </h3>

                            @if (Auth::user()->line_user_id)
                                <p class="mt-1.5 text-sm font-semibold text-green-700">
                                    ✓ 連携済み
                                </p>
                            @else
                                <p class="mt-1.5 text-sm leading-relaxed text-gray-600">
                                    シフト公開・前日のお知らせをLINEで受け取れます。
                                </p>
                            @endif
                        </div>

                        @if (!Auth::user()->line_user_id)
                            <a
                                href="{{ route('line.connect') }}"
                                class="shrink-0 rounded-xl bg-green-600 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2"
                            >
                                LINEと連携
                            </a>
                        @else
                            <div class="shrink-0 flex h-10 w-10 items-center justify-center rounded-full bg-white text-lg font-bold text-green-600 shadow-sm ring-1 ring-green-100">
                                ✓
                            </div>
                        @endif

                    </div>

                </div>
            </section>

        </div>
    </div>
</x-app-layout>