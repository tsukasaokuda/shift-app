<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-bold text-gray-900">
            出勤不可日
        </h2>
    </x-slot>

    @php
        /*
         * 登録済みデータを
         *
         * [
         *   '2026-11-01' => ['lunch'],
         *   '2026-11-02' => ['lunch', 'dinner'],
         * ]
         *
         * のような形にして、各チェックボックスの初期状態に使う。
         */
        $registered = $unavailableDates
            ->groupBy(function ($item) {
                return \Carbon\Carbon::parse($item->date)->toDateString();
            })
            ->map(function ($items) {
                return $items->pluck('shift_type')->toArray();
            });
    @endphp


    <div class="py-5 sm:py-10">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">

            {{-- 成功メッセージ --}}
            @if (session('success'))
                <div class="mb-4 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800">
                    {{ session('success') }}
                </div>
            @endif


            {{-- 説明 --}}
            <div class="mb-4 rounded-2xl border border-orange-100 bg-orange-50">
                <div class="border-l-4 border-orange-400 px-5 py-4">

                    <p class="text-sm font-bold text-orange-700">
                        出勤できない時間帯を選択
                    </p>

                    <p class="mt-1 text-sm leading-relaxed text-gray-600">
                        出勤できない日の「昼」「夜」を選択してください。
                        登録済みの時間帯には、あらかじめチェックが入っています。
                    </p>

                </div>
            </div>


            {{-- 月選択 --}}
            <section class="rounded-2xl border border-gray-200 bg-white shadow-sm">

                <form
                    method="GET"
                    action="/unavailable"
                    class="flex items-end gap-3 px-4 py-4 sm:px-6"
                >

                    <div class="min-w-0 flex-1">

                        <label class="mb-1.5 block text-sm font-semibold text-gray-700">
                            登録する月
                        </label>

                        <input
                            type="month"
                            name="month"
                            value="{{ $targetMonth }}"
                            class="block w-full rounded-lg border-gray-300 bg-white text-base shadow-sm focus:border-orange-400 focus:ring-orange-400"
                        >

                    </div>


                    <button
                        type="submit"
                        class="shrink-0 rounded-lg bg-slate-800 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-400 focus:ring-offset-2"
                    >
                        表示
                    </button>

                </form>

            </section>


            {{-- 月間登録フォーム --}}
            <section class="mt-4 rounded-2xl border border-gray-200 bg-white shadow-sm">

                <form method="POST" action="/unavailable">
                    @csrf

                    <input
                        type="hidden"
                        name="month"
                        value="{{ $targetMonth }}"
                    >


                    {{-- ヘッダー --}}
                    <div class="border-b border-gray-100 px-4 py-5 sm:px-6">

                        <div class="flex items-end justify-between gap-4">

                            <div>

                                <p class="text-xs font-medium text-gray-500">
                                    UNAVAILABLE DAYS
                                </p>

                                <h3 class="mt-0.5 text-lg font-bold text-gray-900">
                                    {{ \Carbon\Carbon::parse($targetMonth . '-01')->format('Y年n月') }}
                                </h3>

                            </div>

                            <span class="rounded-full bg-orange-50 px-3 py-1 text-xs font-bold text-orange-700">
                                月間登録
                            </span>

                        </div>


                        {{-- 一括操作 --}}
                        <div class="mt-4">

                            <p class="mb-2 text-xs font-semibold text-gray-500">
                                一括選択
                            </p>

                            <div class="grid grid-cols-3 gap-2">

                                <button
                                    type="button"
                                    onclick="selectAllShiftType('lunch')"
                                    class="rounded-lg border border-amber-200 bg-amber-50 px-2 py-2.5 text-xs font-bold text-amber-700 transition hover:bg-amber-100"
                                >
                                    昼を全選択
                                </button>

                                <button
                                    type="button"
                                    onclick="selectAllShiftType('dinner')"
                                    class="rounded-lg border border-blue-200 bg-blue-50 px-2 py-2.5 text-xs font-bold text-blue-700 transition hover:bg-blue-100"
                                >
                                    夜を全選択
                                </button>

                                <button
                                    type="button"
                                    onclick="clearAllUnavailable()"
                                    class="rounded-lg border border-gray-200 bg-white px-2 py-2.5 text-xs font-bold text-gray-600 transition hover:bg-gray-50"
                                >
                                    すべて解除
                                </button>

                            </div>

                        </div>

                    </div>


                    {{-- 日付一覧 --}}
                    <div class="divide-y divide-gray-100">

                        @foreach ($calendarDays as $day)

                            @php
                                $date = $day->toDateString();

                                $dayOfWeek = [
                                    '日',
                                    '月',
                                    '火',
                                    '水',
                                    '木',
                                    '金',
                                    '土',
                                ][$day->dayOfWeek];

                                $isSunday = $day->dayOfWeek === 0;
                                $isSaturday = $day->dayOfWeek === 6;

                                $registeredTypes = $registered->get($date, []);

                                $lunchChecked = in_array(
                                    'lunch',
                                    $registeredTypes,
                                    true
                                );

                                $dinnerChecked = in_array(
                                    'dinner',
                                    $registeredTypes,
                                    true
                                );
                            @endphp


                            <div class="px-4 py-3.5 sm:px-6">

                                <div class="grid grid-cols-[74px_1fr] items-center gap-3 sm:grid-cols-[100px_1fr]">


                                    {{-- 日付 --}}
                                    <div>

                                        <div class="flex items-baseline gap-1">

                                            <span class="text-lg font-bold text-gray-900">
                                                {{ $day->format('n/j') }}
                                            </span>

                                            <span
                                                class="
                                                    text-xs font-bold
                                                    {{ $isSunday
                                                        ? 'text-red-500'
                                                        : ($isSaturday
                                                            ? 'text-blue-500'
                                                            : 'text-gray-400') }}
                                                "
                                            >
                                                （{{ $dayOfWeek }}）
                                            </span>

                                        </div>

                                    </div>


                                    {{-- 昼・夜 --}}
                                    <div class="grid grid-cols-2 gap-2">


                                        {{-- 昼 --}}
                                        <label class="relative cursor-pointer">

                                            <input
                                                type="checkbox"
                                                name="unavailable[{{ $date }}][]"
                                                value="lunch"
                                                data-shift-type="lunch"
                                                class="peer sr-only"
                                                @checked($lunchChecked)
                                            >

                                            <div
                                                class="
                                                    flex min-h-[58px] items-center rounded-xl
                                                    border-2 border-gray-200 bg-white px-3 py-2
                                                    transition
                                                    hover:border-orange-200 hover:bg-orange-50/50
                                                    peer-checked:border-orange-400
                                                    peer-checked:bg-orange-50
                                                    peer-checked:ring-1
                                                    peer-checked:ring-orange-200
                                                "
                                            >

                                                <div>

                                                    <div class="text-sm font-bold text-gray-800">
                                                        昼
                                                    </div>

                                                    <div class="mt-0.5 hidden text-[11px] text-gray-400 sm:block">
                                                        11:00〜15:30
                                                    </div>

                                                </div>

                                            </div>


                                            {{-- チェックマーク --}}
                                            <div
                                                class="
                                                    pointer-events-none absolute right-3 top-1/2
                                                    flex h-5 w-5 -translate-y-1/2 items-center justify-center
                                                    rounded-full border-2 border-gray-300 bg-white
                                                    text-[10px] font-bold text-transparent
                                                    transition
                                                    peer-checked:border-orange-500
                                                    peer-checked:bg-orange-500
                                                    peer-checked:text-white
                                                "
                                            >
                                                ✓
                                            </div>

                                        </label>


                                        {{-- 夜 --}}
                                        <label class="relative cursor-pointer">

                                            <input
                                                type="checkbox"
                                                name="unavailable[{{ $date }}][]"
                                                value="dinner"
                                                data-shift-type="dinner"
                                                class="peer sr-only"
                                                @checked($dinnerChecked)
                                            >

                                            <div
                                                class="
                                                    flex min-h-[58px] items-center rounded-xl
                                                    border-2 border-gray-200 bg-white px-3 py-2
                                                    transition
                                                    hover:border-orange-200 hover:bg-orange-50/50
                                                    peer-checked:border-orange-400
                                                    peer-checked:bg-orange-50
                                                    peer-checked:ring-1
                                                    peer-checked:ring-orange-200
                                                "
                                            >

                                                <div>

                                                    <div class="text-sm font-bold text-gray-800">
                                                        夜
                                                    </div>

                                                    <div class="mt-0.5 hidden text-[11px] text-gray-400 sm:block">
                                                        17:00〜22:00
                                                    </div>

                                                </div>

                                            </div>


                                            {{-- チェックマーク --}}
                                            <div
                                                class="
                                                    pointer-events-none absolute right-3 top-1/2
                                                    flex h-5 w-5 -translate-y-1/2 items-center justify-center
                                                    rounded-full border-2 border-gray-300 bg-white
                                                    text-[10px] font-bold text-transparent
                                                    transition
                                                    peer-checked:border-orange-500
                                                    peer-checked:bg-orange-500
                                                    peer-checked:text-white
                                                "
                                            >
                                                ✓
                                            </div>

                                        </label>

                                    </div>

                                </div>

                            </div>

                        @endforeach

                    </div>


                    {{-- 保存 --}}
                    <div class="border-t border-gray-100 bg-gray-50 px-4 py-4 sm:px-6">

                        <button
                            type="submit"
                            class="w-full rounded-xl bg-orange-500 px-4 py-3.5 text-sm font-bold text-white shadow-sm transition hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-400 focus:ring-offset-2"
                        >
                            この内容で保存
                        </button>

                        <p class="mt-2 text-center text-xs leading-relaxed text-gray-400">
                            チェックを外して保存すると、その登録は解除されます。
                        </p>

                    </div>

                </form>

            </section>


            {{-- フィードバック --}}
            <div class="mt-6 pb-6 text-center">

                <a
                    href="https://docs.google.com/forms/d/e/1FAIpQLSfXurEavhCz546NTm0IBUeANwKLCAM5iVD417qsCRAyxBVyig/viewform?usp=header"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="text-sm font-medium text-gray-500 underline decoration-gray-300 underline-offset-4 transition hover:text-gray-700"
                >
                    💡 改善提案・不具合報告はこちら
                </a>

            </div>

        </div>
    </div>


    {{-- 一括選択 --}}
    <script>

        function selectAllShiftType(shiftType) {

            document
                .querySelectorAll(
                    `input[data-shift-type="${shiftType}"]`
                )
                .forEach(function (checkbox) {
                    checkbox.checked = true;
                });

        }


        function clearAllUnavailable() {

            document
                .querySelectorAll(
                    'input[data-shift-type]'
                )
                .forEach(function (checkbox) {
                    checkbox.checked = false;
                });

        }

    </script>

</x-app-layout>