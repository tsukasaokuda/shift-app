<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            管理者画面
        </h2>
    </x-slot>

    <div class="py-5 sm:py-10">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            {{-- 成功メッセージ --}}
            @if (session('success'))
                <div class="mb-4 p-4 bg-green-100 text-green-800 rounded">
                    {{ session('success') }}
                </div>
            @endif

            {{-- エラーメッセージ --}}
            @if (session('error'))
                <div
                    role="alert"
                    class="mb-4 p-4 bg-red-100 text-red-800 rounded"
                >
                    {{ session('error') }}
                </div>
            @endif

            {{-- バリデーションエラー --}}
            @if ($errors->any())
                <div
                    role="alert"
                    class="mb-4 p-4 bg-red-100 text-red-800 rounded"
                >
                    <p class="font-bold mb-2">
                        操作を完了できませんでした
                    </p>

                    <ul class="list-disc pl-5 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            {{-- 対象月 --}}
            <section class="mb-4 rounded-2xl border border-gray-200 bg-white shadow-sm">
                {{-- 年月移動用の変数 --}}
                @php
                    $displayMonth = \Carbon\Carbon::parse($targetMonth . '-01');

                    $previousMonth = $displayMonth->copy()
                        ->subMonthNoOverflow()->format('Y-m');

                    $nextMonth = $displayMonth->copy()
                        ->addMonthNoOverflow()->format('Y-m');

                    $currentMonth = \Carbon\Carbon::today()
                        ->format('Y-m');

                    $upcomingMonth = \Carbon\Carbon::today()
                        ->addMonthNoOverflow()->format('Y-m');

                    $shortageQuery = $showOnlyShortage ? '&shortage=1' : '';
                @endphp

                {{-- 年月移動ナビゲーション --}}
                <div class="border-b border-gray-100 px-4 pt-4 pb-3 sm:px-6">

                    <div class="flex items-center justify-between gap-2">

                        <a
                            href="/admin?month={{ $previousMonth }}{{ $shortageQuery }}"
                            class="shrink-0 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-100"
                        >
                            ‹ 前月
                        </a>

                        <h3 class="text-center text-lg font-bold text-gray-900 sm:text-xl">
                            {{ $displayMonth->format('Y年n月') }}
                        </h3>

                        <a
                            href="/admin?month={{ $nextMonth }}{{ $shortageQuery }}"
                            class="shrink-0 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-100"
                        >
                            翌月 ›
                        </a>

                    </div>

                    <div class="mt-3 flex justify-center gap-2">

                        <a
                            href="/admin?month={{ $currentMonth }}{{ $shortageQuery }}"
                            class="rounded-lg px-4 py-2 text-sm font-semibold {{ $targetMonth === $currentMonth ? 'bg-slate-800 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}"
                        >
                            今月
                        </a>

                        <a
                            href="/admin?month={{ $upcomingMonth }}{{ $shortageQuery }}"
                            class="rounded-lg px-4 py-2 text-sm font-semibold {{ $targetMonth === $upcomingMonth ? 'bg-slate-800 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}"
                        >
                            来月
                        </a>

                    </div>

                </div>

                <form
                    method="GET"
                    action="/admin"
                    class="px-4 py-4 sm:flex sm:items-end sm:gap-4 sm:px-6"
                >
                    <div class="flex-1">
                        <p class="text-xs font-medium text-gray-500">
                            SHIFT MANAGEMENT
                        </p>

                        <label class="mt-1 block text-sm font-bold text-gray-900">
                            管理する月
                        </label>

                        <input
                            type="month"
                            name="month"
                            value="{{ $targetMonth }}"
                            class="mt-2 block w-full rounded-lg border-gray-300 bg-white text-base shadow-sm focus:border-blue-400 focus:ring-blue-400"
                        >
                    </div>

                    <label class="mt-3 flex items-center gap-2 rounded-lg bg-red-50 px-3 py-2.5 text-sm font-semibold text-red-700 sm:mt-0">
                        <input
                            type="checkbox"
                            name="shortage"
                            value="1"
                            {{ $showOnlyShortage ? 'checked' : '' }}
                            class="rounded border-gray-300 text-red-500 focus:ring-red-400"
                        >

                        不足シフトのみ
                    </label>

                    <button
                        type="submit"
                        class="mt-3 w-full rounded-lg bg-slate-800 px-5 py-2.5 text-sm font-bold text-white sm:mt-0 sm:w-auto"
                    >
                        表示
                    </button>
                </form>
            </section>


            {{-- シフト作成フロー --}}
            <section class="mb-4 rounded-2xl border border-gray-200 bg-white shadow-sm">
                <div class="px-4 py-5 sm:px-6">

                    <div class="mb-5">
                        <p class="text-xs font-medium text-gray-500">
                            SHIFT WORKFLOW
                        </p>

                        <h3 class="mt-0.5 text-lg font-bold text-gray-900">
                            {{ \Carbon\Carbon::parse($targetMonth . '-01')->format('Y年n月') }}のシフト操作
                        </h3>

                        <p class="mt-1 text-sm text-gray-500">
                            左から順番にシフトを作成・公開します。
                        </p>
                    </div>


                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">

                        {{-- STEP 1 --}}
                        <form method="POST" action="/admin/generate-slots">
                            @csrf
                            <input type="hidden" name="month" value="{{ $targetMonth }}">

                            <button
                                type="submit"
                                onclick="return confirm('{{ $targetMonth }} の勤務枠を生成しますか？')"
                                class="h-full w-full rounded-xl border border-blue-100 bg-blue-50 px-3 py-4 text-left transition hover:bg-blue-100"
                            >
                                <span class="text-xs font-bold text-blue-500">
                                    STEP 1
                                </span>

                                <span class="mt-1 block font-bold text-gray-900">
                                    勤務枠を生成
                                </span>

                                <span class="mt-1 block text-xs leading-relaxed text-gray-500">
                                    営業日の勤務枠を作成
                                </span>
                            </button>
                        </form>


                        {{-- STEP 2 --}}
                        <form method="POST" action="/admin/generate-shifts">
                            @csrf
                            <input type="hidden" name="month" value="{{ $targetMonth }}">

                            <button
                                type="submit"
                                onclick="return confirm('{{ $targetMonth }} の勤務枠にスタッフを自動割当しますか？')"
                                class="h-full w-full rounded-xl border border-emerald-100 bg-emerald-50 px-3 py-4 text-left transition hover:bg-emerald-100"
                            >
                                <span class="text-xs font-bold text-emerald-600">
                                    STEP 2
                                </span>

                                <span class="mt-1 block font-bold text-gray-900">
                                    自動割当
                                </span>

                                <span class="mt-1 block text-xs leading-relaxed text-gray-500">
                                    スタッフを自動配置
                                </span>
                            </button>
                        </form>


                        {{-- STEP 3 --}}
                        @if (in_array($monthStatus, ['draft', 'mixed']))

                            <form method="POST" action="/admin/publish-shifts">
                                @csrf
                                <input type="hidden" name="month" value="{{ $targetMonth }}">

                                <button
                                    type="submit"
                                    onclick="return confirm('{{ $targetMonth }} のシフトを仮公開しますか？')"
                                    class="h-full w-full rounded-xl border border-violet-100 bg-violet-50 px-3 py-4 text-left transition hover:bg-violet-100"
                                >
                                    <span class="text-xs font-bold text-violet-600">
                                        STEP 3
                                    </span>

                                    <span class="mt-1 block font-bold text-gray-900">
                                        {{ $monthStatus === 'mixed' ? '仮公開を完了' : 'シフト仮公開' }}
                                    </span>

                                    <span class="mt-1 block text-xs leading-relaxed text-gray-500">
                                        {{ $monthStatus === 'mixed' ? '残りの下書きを公開' : 'LINE確認依頼を自動送信' }}
                                    </span>
                                </button>
                            </form>

                        @elseif ($monthStatus === 'published')

                            <form method="POST" action="/admin/resend-published-notification">
                                @csrf
                                <input type="hidden" name="month" value="{{ $targetMonth }}">

                                <button
                                    type="submit"
                                    onclick="return confirm('{{ $targetMonth }} のLINE再確認依頼を、LINE連携済みの全スタッフに送信しますか？')"
                                    class="h-full w-full rounded-xl border border-violet-100 bg-violet-50 px-3 py-4 text-left transition hover:bg-violet-100"
                                >
                                    <span class="text-xs font-bold text-violet-600">
                                        STEP 3
                                    </span>

                                    <span class="mt-1 block font-bold text-gray-900">
                                        LINE再確認依頼
                                    </span>

                                    <span class="mt-1 block text-xs leading-relaxed text-gray-500">
                                        調整後に任意で送信
                                    </span>
                                </button>
                            </form>

                        @else

                            <div class="h-full w-full rounded-xl border border-gray-200 bg-gray-100 px-3 py-4 text-left">
                                <span class="text-xs font-bold text-gray-400">
                                    STEP 3
                                </span>

                                <span class="mt-1 block font-bold text-gray-500">
                                    {{ $monthStatus === 'locked' ? '仮公開完了' : 'シフト仮公開' }}
                                </span>

                                <span class="mt-1 block text-xs leading-relaxed text-gray-400">
                                    @if ($monthStatus === 'locked')
                                        正式確定済み
                                    @elseif ($monthStatus === 'empty')
                                        勤務枠の生成が必要
                                    @else
                                        公開状態の確認が必要
                                    @endif
                                </span>
                            </div>

                        @endif

                        {{-- STEP 4 --}}
                        @if ($monthStatus === 'published')

                            <form method="POST" action="/admin/lock-shifts">
                                @csrf
                                <input type="hidden" name="month" value="{{ $targetMonth }}">

                                <button
                                    type="submit"
                                    onclick="return confirm('{{ $targetMonth }} のシフトを正式確定しますか？LINE連携済みのスタッフに個人別の勤務一覧を送信します。確定後は通常の編集ができなくなります。')"
                                    class="h-full w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-4 text-left transition hover:bg-slate-100"
                                >
                                    <span class="text-xs font-bold text-slate-500">
                                        STEP 4
                                    </span>

                                    <span class="mt-1 block font-bold text-gray-900">
                                        シフト正式確定
                                    </span>

                                    <span class="mt-1 block text-xs leading-relaxed text-gray-500">
                                        個人別勤務一覧をLINE送信
                                    </span>
                                </button>
                            </form>

                        @else

                            <div class="h-full w-full rounded-xl border border-gray-200 bg-gray-100 px-3 py-4 text-left">
                                <span class="text-xs font-bold text-gray-400">
                                    STEP 4
                                </span>

                                <span class="mt-1 block font-bold text-gray-500">
                                    {{ $monthStatus === 'locked' ? '正式確定済み' : 'シフト正式確定' }}
                                </span>

                                <span class="mt-1 block text-xs leading-relaxed text-gray-400">
                                    @if ($monthStatus === 'locked')
                                        通常の編集は不可
                                    @elseif ($monthStatus === 'empty')
                                        勤務枠の生成が必要
                                    @elseif ($monthStatus === 'inconsistent')
                                        公開状態の確認が必要
                                    @else
                                        仮公開後に操作可能
                                    @endif
                                </span>
                            </div>

                        @endif
                    </div>


                    {{-- 補助操作 --}}
                    <div class="mt-5 border-t border-gray-100 pt-4">

                        <p class="mb-3 text-xs font-bold text-gray-400">
                            その他の操作
                        </p>

                        <div class="grid gap-2 sm:grid-cols-3">

                            <a
                                href="/admin/print-shifts?month={{ $targetMonth }}"
                                target="_blank"
                                class="rounded-lg border border-gray-200 bg-white px-4 py-3 text-center text-sm font-semibold text-gray-700 transition hover:bg-gray-50"
                            >
                                印刷用シフト
                            </a>


                            <form method="POST" action="/admin/resolve-unavailable-conflicts">
                                @csrf
                                <input type="hidden" name="month" value="{{ $targetMonth }}">

                                <button
                                    type="submit"
                                    onclick="return confirm('{{ $targetMonth }} の出勤不可と矛盾する割当だけ解除しますか？確定済みシフトは変更されません。')"
                                    class="w-full rounded-lg border border-orange-200 bg-orange-50 px-4 py-3 text-sm font-semibold text-orange-700 transition hover:bg-orange-100"
                                >
                                    欠勤希望との矛盾を解除
                                </button>
                            </form>


                            <form method="POST" action="/admin/regenerate-shifts">
                                @csrf
                                <input type="hidden" name="month" value="{{ $targetMonth }}">

                                <button
                                    type="submit"
                                    onclick="return confirm('{{ $targetMonth }} の未確定シフトを全削除して再生成します。確定済みシフトは保持されます。本当に実行しますか？')"
                                    class="w-full rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700 transition hover:bg-red-100"
                                >
                                    全リセット再生成
                                </button>
                            </form>

                        </div>
                    </div>

                </div>
            </section>

            {{-- 店舗休業設定 --}}
            <div class="mb-8">

                @php
                    /*
                    * 登録済み休業日を
                    *
                    * [
                    *   '2026-11-04' => ['lunch', 'dinner'],
                    *   '2026-11-11' => ['dinner'],
                    * ]
                    *
                    * の形に変換
                    */
                    $registeredStoreHolidays = $storeHolidayDates
                        ->groupBy(function ($item) {
                            return \Carbon\Carbon::parse($item->holiday_date)->toDateString();
                        })
                        ->map(function ($items) {
                            return $items->pluck('shift_type')->toArray();
                        });
                @endphp


                <section
                    x-data="{ open: false }"
                    class="rounded-2xl border border-gray-200 bg-white shadow-sm">

                    {{-- 見出し --}}
                    {{-- 折りたたみ見出し --}}
                    <button
                        type="button"
                        @click="open = !open"
                        class="flex w-full items-center justify-between gap-4 px-4 py-4 text-left sm:px-6">

                        <div class="min-w-0">
                            <p class="text-xs font-medium text-gray-500">
                                STORE HOLIDAYS
                            </p>

                            <div class="mt-0.5 flex flex-wrap items-center gap-2">
                                <h3 class="text-base font-bold text-gray-900">
                                    店舗休業設定
                                </h3>

                                <span class="rounded-full bg-red-50 px-2.5 py-1 text-xs font-bold text-red-700">
                                    {{ $storeHolidayDates->count() }}枠設定
                                </span>
                            </div>

                            <p class="mt-1 text-xs text-gray-500">
                                {{ \Carbon\Carbon::parse($targetMonth . '-01')->format('Y年n月') }}
                            </p>
                        </div>

                        <div class="flex shrink-0 items-center gap-2 text-sm font-bold text-gray-500">
                            <span x-text="open ? '閉じる' : '設定する'"></span>

                            <svg
                                class="h-4 w-4 transition-transform duration-200"
                                :class="{ 'rotate-180': open }"
                                viewBox="0 0 20 20"
                                fill="currentColor"
                            >
                                <path
                                    fill-rule="evenodd"
                                    d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.51a.75.75 0 01-1.08 0l-4.25-4.51a.75.75 0 01.02-1.06z"
                                    clip-rule="evenodd"
                                />
                            </svg>
                        </div>
                    </button>

                    {{-- 折りたたみ内容 --}}
                    <div
                        x-show="open"
                        x-collapse
                        class="border-t border-gray-100">
                        <div class="px-4 py-5 sm:px-6">

                        {{-- 正式確定後の営業再開用フォーム --}}
                        @if ($monthStatus === 'locked')
                            @foreach ($storeHolidayDates as $holiday)
                                <form
                                    id="reopen-holiday-{{ $holiday->id }}"
                                    method="POST"
                                    action="{{ route('admin.shifts.locked.reopen', $holiday) }}"
                                    onsubmit="
                                        const reason = prompt(
                                            'この休業枠の営業を再開します。\n勤務スタッフは再開後に割り当ててください。\n\n再開理由（任意）を入力してください。\nOKで実行、キャンセルで中止します。',
                                            ''
                                        );

                                        if (reason === null) return false;
                                        if (reason.length > 500) {
                                            alert('再開理由は500文字以内で入力してください。');
                                            return false;
                                        }
                                        this.elements['reason'].value = reason;
                                        return true;
                                    "
                                >
                                    @csrf

                                    <input type="hidden" name="reason" value="">
                                </form>
                            @endforeach

                            <div class="mb-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">
                                この月は正式確定済みです。
                                休業設定の一括変更はできません。
                                営業再開は各休業枠から個別に操作してください。
                            </div>

                        @endif

                    {{-- 月間休業フォーム --}}
                    <form
                        method="POST"
                        action="/admin/store-holiday-dates"
                        onsubmit="return safeSubmitStoreHoliday(this)">

                        @csrf

                        <input
                            type="hidden"
                            name="month"
                            value="{{ $targetMonth }}"
                        >
                        <input
                            type="hidden"
                            name="confirmed_shift_ids"
                            value="[]"
                        >

                        {{-- 日付一覧 --}}
                        <div class="divide-y divide-gray-100">

                            @foreach ($holidayCalendarDays as $day)

                                @php
                                    $date = $day->toDateString();

                                    $dayOfWeek = [
                                        '日',
                                        '月',
                                        '火',
                                        '水',
                                        '木',
                                        '金',
                                        '土'
                                    ][$day->dayOfWeek];

                                    $isSunday = $day->dayOfWeek === 0;
                                    $isSaturday = $day->dayOfWeek === 6;

                                    $registeredTypes = $registeredStoreHolidays->get(
                                        $date,
                                        []
                                    );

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

                                    // 対象日の全勤務枠を取得
                                    $daySlots = $allShiftSlots->get($date, collect());

                                    $lunchSlot = $daySlots->firstWhere('shift_type', 'lunch');
                                    $dinnerSlot = $daySlots->firstWhere('shift_type', 'dinner');

                                    // 割当済みスタッフの名前を取得
                                    $lunchStaffNames = $lunchSlot
                                        ? $lunchSlot->shifts->map(function ($shift) {
                                            return $shift->user?->name ?? '不明なスタッフ';
                                        })->values()->toArray()
                                        : [];

                                    $dinnerStaffNames = $dinnerSlot
                                        ? $dinnerSlot->shifts->map(function ($shift) {
                                            return $shift->user?->name ?? '不明なスタッフ';
                                        })->values()->toArray()
                                        : [];
                                    // 割当データのIDを取得
                                    $lunchShiftIds = $lunchSlot
                                        ? $lunchSlot->shifts->pluck('id')->values()->toArray()
                                        : [];

                                    $dinnerShiftIds = $dinnerSlot
                                        ? $dinnerSlot->shifts->pluck('id')->values()->toArray()
                                        : [];

                                    // 営業再開に使用する休業日モデルを取得
                                    $lunchHoliday = $storeHolidayDates->first(function ($holiday) use ($date) {
                                        return \Carbon\Carbon::parse($holiday->holiday_date)->toDateString() === $date
                                            && $holiday->shift_type === 'lunch';
                                    });

                                    $dinnerHoliday = $storeHolidayDates->first(function ($holiday) use ($date) {
                                        return \Carbon\Carbon::parse($holiday->holiday_date)->toDateString() === $date
                                            && $holiday->shift_type === 'dinner';
                                    });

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
                                                    name="holidays[{{ $date }}][]"
                                                    value="lunch"
                                                    data-store-holiday-type="lunch"
                                                    data-date="{{ $date }}"
                                                    data-original-checked="{{ $lunchChecked ? '1' : '0' }}"
                                                    data-staff-names="{{ json_encode($lunchStaffNames, JSON_UNESCAPED_UNICODE) }}"
                                                    class="peer sr-only"
                                                    data-shift-ids="{{ json_encode($lunchShiftIds) }}"
                                                    @checked($lunchChecked)
                                                    @disabled($monthStatus === 'locked')
                                                >

                                                <div
                                                    class="
                                                        flex min-h-[58px] items-center rounded-xl
                                                        border-2 border-gray-200 bg-white px-3 py-2
                                                        transition
                                                        hover:border-red-200 hover:bg-red-50/50
                                                        peer-checked:border-red-400
                                                        peer-checked:bg-red-50
                                                        peer-checked:ring-1
                                                        peer-checked:ring-red-200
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


                                                {{-- 選択マーク --}}
                                                <div
                                                    class="
                                                        pointer-events-none absolute right-3 top-1/2
                                                        flex h-5 w-5 -translate-y-1/2 items-center justify-center
                                                        rounded-full border-2 border-gray-300 bg-white
                                                        text-[10px] font-bold text-transparent
                                                        transition
                                                        peer-checked:border-red-500
                                                        peer-checked:bg-red-500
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
                                                    name="holidays[{{ $date }}][]"
                                                    value="dinner"
                                                    data-store-holiday-type="dinner"
                                                    data-date="{{ $date }}"
                                                    data-original-checked="{{ $dinnerChecked ? '1' : '0' }}"
                                                    data-staff-names="{{ json_encode($dinnerStaffNames, JSON_UNESCAPED_UNICODE) }}"
                                                    class="peer sr-only"
                                                    data-shift-ids="{{ json_encode($dinnerShiftIds) }}"
                                                    @checked($dinnerChecked)
                                                    @disabled($monthStatus === 'locked')
                                                >

                                                <div
                                                    class="
                                                        flex min-h-[58px] items-center rounded-xl
                                                        border-2 border-gray-200 bg-white px-3 py-2
                                                        transition
                                                        hover:border-red-200 hover:bg-red-50/50
                                                        peer-checked:border-red-400
                                                        peer-checked:bg-red-50
                                                        peer-checked:ring-1
                                                        peer-checked:ring-red-200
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


                                                {{-- 選択マーク --}}
                                                <div
                                                    class="
                                                        pointer-events-none absolute right-3 top-1/2
                                                        flex h-5 w-5 -translate-y-1/2 items-center justify-center
                                                        rounded-full border-2 border-gray-300 bg-white
                                                        text-[10px] font-bold text-transparent
                                                        transition
                                                        peer-checked:border-red-500
                                                        peer-checked:bg-red-500
                                                        peer-checked:text-white
                                                    "
                                                >
                                                    ✓
                                                </div>

                                            </label>

                                                {{-- 正式確定後の営業再開ボタン --}}
                                                @if ($monthStatus === 'locked')

                                                    {{-- ランチ --}}
                                                    <div>
                                                        @if ($lunchHoliday && !$lunchSlot)

                                                            <button
                                                                type="submit"
                                                                form="reopen-holiday-{{ $lunchHoliday->id }}"
                                                                class="w-full rounded-lg border border-green-300 bg-green-50 px-2 py-2.5 text-xs font-bold text-green-700 transition hover:bg-green-100"
                                                            >
                                                                営業再開
                                                            </button>

                                                        @endif
                                                    </div>

                                                    {{-- 夜 --}}
                                                    <div>
                                                        @if ($dinnerHoliday && !$dinnerSlot)

                                                            <button
                                                                type="submit"
                                                                form="reopen-holiday-{{ $dinnerHoliday->id }}"
                                                                class="w-full rounded-lg border border-green-300 bg-green-50 px-2 py-2.5 text-xs font-bold text-green-700 transition hover:bg-green-100"
                                                            >
                                                                営業再開
                                                            </button>

                                                        @endif
                                                    </div>

                                                @endif

                                        </div>

                                    </div>

                                </div>

                            @endforeach

                        </div>


                        {{-- 保存 --}}
                        @if ($monthStatus !== 'locked')
                            <div class="border-t border-gray-100 bg-gray-50 px-4 py-4 sm:px-6">

                                <button
                                    type="submit"
                                    class="w-full rounded-xl bg-red-500 px-4 py-3.5 text-sm font-bold text-white shadow-sm transition hover:bg-red-600 focus:outline-none focus:ring-2 focus:ring-red-400 focus:ring-offset-2"
                                >
                                    この月の休業設定を保存
                                </button>

                                <p class="mt-2 text-center text-xs leading-relaxed text-gray-400">
                                    ✓を付けた時間帯は勤務枠を生成しません。
                                    チェックを外して保存すると休業設定が解除されます。
                                </p>

                            </div>
                        @endif

                    </form>

                </section>

            </div>


            {{-- 店舗休業設定：一括操作 --}}
            <script>

                function selectAllStoreHoliday(shiftType) {

                    document
                        .querySelectorAll(
                            `input[data-store-holiday-type="${shiftType}"]`
                        )
                        .forEach(function (checkbox) {
                            checkbox.checked = true;
                        });

                }


                function clearAllStoreHolidays() {

                    document
                        .querySelectorAll(
                            'input[data-store-holiday-type]'
                        )
                        .forEach(function (checkbox) {
                            checkbox.checked = false;
                        });

                }

                function safeSubmitStoreHoliday(form) {

                    try {
                        return confirmStoreHolidayChanges(form) === true;
                    } catch (error) {
                        console.error(
                            '休業日設定の確認処理でエラーが発生しました。',
                            error
                        );
                        window.alert(
                            '休業日設定の確認処理でエラーが発生しました。\n' +
                            '保存は行われていません。\n' +
                            '画面を再読み込みしてから、もう一度お試しください。'
                        );
                        return false;
                    }
                }

                function confirmStoreHolidayChanges(form) {

                    form.elements['confirmed_shift_ids'].value = '[]';

                    const checkboxes = form.querySelectorAll(
                        'input[data-store-holiday-type]'
                    );

                    const affectedSlots = [];
                    const affectedShiftIds = [];

                    let affectedStaffCount = 0;

                    checkboxes.forEach(function (checkbox) {

                        const originalChecked =
                            checkbox.dataset.originalChecked === '1';

                        const currentChecked = checkbox.checked;

                        // 新しく休業に変更された勤務枠だけを対象にする
                        if (originalChecked || !currentChecked) {
                            return;
                        }

                        const staffNames = JSON.parse(
                            checkbox.dataset.staffNames || '[]'
                        );

                        // スタッフが未割当なら確認対象外
                        if (staffNames.length === 0) {
                            return;
                        }

                        const date = checkbox.dataset.date;

                        const shiftLabel =
                            checkbox.value === 'lunch' ? '昼' : '夜';

                        affectedSlots.push(
                            `${date}（${shiftLabel}）：${staffNames.join('、')}`
                        );

                        affectedStaffCount += staffNames.length;
                        const shiftIds = JSON.parse(
                            checkbox.dataset.shiftIds || '[]'
                        );

                        affectedShiftIds.push(...shiftIds);
                    });

                    // 削除対象がなければそのまま保存
                    if (affectedSlots.length === 0) {
                        return true;
                    }

                    // 削除対象をまとめて確認
                    const message = [
                        '【休業日変更の確認】',
                        '',
                        '以下のスタッフの勤務予定が削除されます。',
                        '',
                        ...affectedSlots,
                        '',
                        `削除される勤務枠：${affectedSlots.length}件`,
                        `削除されるスタッフ割当：${affectedStaffCount}件`,
                        '',
                        'LINE通知は自動送信されません。',
                        '',
                        'この内容で休業日設定を保存しますか？'
                    ].join('\n');

                    const confirmed = window.confirm(message);

                    if (confirmed) {
                        form.elements['confirmed_shift_ids'].value =
                            JSON.stringify(affectedShiftIds);
                    }

                    return confirmed;
                }
            </script>

            {{-- スタッフ別 出勤不可日 --}}
            <section class="mt-5 rounded-2xl border border-gray-200 bg-white shadow-sm">
                <div class="px-4 py-5 sm:px-6 sm:py-6">

                    <div class="mb-5">
                        <p class="text-xs font-medium text-gray-500">
                            UNAVAILABLE DATES
                        </p>

                        <h3 class="mt-0.5 text-lg font-bold text-gray-900">
                            スタッフ別 出勤不可日
                        </h3>

                        <p class="mt-1 text-sm text-gray-500">
                            {{ \Carbon\Carbon::parse($targetMonth . '-01')->format('Y年n月') }}の登録状況
                        </p>
                    </div>


                    <div class="divide-y divide-gray-100">

                        @foreach ($users->where('role', 'staff') as $user)

                            @php
                                $groupedUnavailableDates = $user->unavailableDates->groupBy('date');
                                $unavailableCount = $groupedUnavailableDates->count();
                            @endphp


                            <div class="py-4 first:pt-0 last:pb-0">

                                {{-- スタッフ名 --}}
                                <div class="flex items-center justify-between gap-3">

                                    <div class="font-bold text-gray-900">
                                        {{ $user->name }}
                                    </div>

                                    @if ($unavailableCount > 0)

                                        <span class="shrink-0 rounded-full bg-orange-50 px-2.5 py-1 text-xs font-bold text-orange-700">
                                            {{ $unavailableCount }}日
                                        </span>

                                    @else

                                        <span class="shrink-0 text-xs font-medium text-gray-400">
                                            登録なし
                                        </span>

                                    @endif

                                </div>


                                {{-- 出勤不可日 --}}
                                @if ($unavailableCount > 0)

                                    <div class="mt-2 flex flex-wrap gap-x-3 gap-y-2">

                                        @foreach ($groupedUnavailableDates as $date => $items)

                                            @php
                                                $types = $items->map(function ($item) {
                                                    return $item->shift_type === 'lunch' ? '昼' : '夜';
                                                })->unique()->values()->toArray();

                                                $unavailableDate = \Carbon\Carbon::parse($date);
                                            @endphp


                                            <div class="flex items-center gap-1.5 text-sm">

                                                <span class="font-bold text-gray-800">
                                                    {{ $unavailableDate->format('n/j') }}
                                                </span>

                                                <span class="text-xs text-gray-400">
                                                    （{{ ['日','月','火','水','木','金','土'][$unavailableDate->dayOfWeek] }}）
                                                </span>

                                                @foreach ($types as $type)

                                                    <span class="rounded-full bg-orange-50 px-1.5 py-0.5 text-[11px] font-bold text-orange-700">
                                                        {{ $type }}
                                                    </span>

                                                @endforeach

                                            </div>

                                        @endforeach

                                    </div>

                                @endif

                            </div>

                        @endforeach

                    </div>
                </div>
            </section>
            {{-- 生成済みシフト一覧 --}}
            <section class="mt-5 rounded-2xl border border-gray-200 bg-white shadow-sm">
                <div class="px-4 py-5 sm:px-6 sm:py-6">

                    {{-- 見出し --}}
                    <div class="mb-5 flex items-end justify-between gap-4">
                        <div>
                            <p class="text-xs font-medium text-gray-500">
                                SHIFT SCHEDULE
                            </p>

                            <h3 class="mt-0.5 text-lg font-bold text-gray-900">
                                生成済みシフト
                            </h3>

                            <p class="mt-1 text-sm text-gray-500">
                                {{ \Carbon\Carbon::parse($targetMonth . '-01')->format('Y年n月') }}
                            </p>
                        </div>

                        @if ($showOnlyShortage)
                            <span class="rounded-full bg-red-50 px-3 py-1.5 text-xs font-bold text-red-600 ring-1 ring-red-100">
                                不足のみ
                            </span>
                        @endif
                    </div>


                    @forelse ($shiftSlots as $date => $slots)

                        @php
                            $carbonDate = \Carbon\Carbon::parse($date);
                            $dayOfWeek = ['日','月','火','水','木','金','土'][$carbonDate->dayOfWeek];

                            $isSunday = $carbonDate->dayOfWeek === 0;
                            $isSaturday = $carbonDate->dayOfWeek === 6;
                        @endphp


                        {{-- 1日分 --}}
                        <section class="border-t border-gray-100 py-5 first:border-t-0 first:pt-0 last:pb-0">

                            {{-- 日付 --}}
                            <div class="mb-3 flex items-baseline gap-2">

                                <span class="text-xl font-bold text-gray-900">
                                    {{ $carbonDate->format('n/j') }}
                                </span>

                                <span
                                    class="text-sm font-bold
                                        {{ $isSunday
                                            ? 'text-red-500'
                                            : ($isSaturday
                                                ? 'text-blue-500'
                                                : 'text-gray-500') }}"
                                >
                                    （{{ $dayOfWeek }}）
                                </span>

                            </div>


                            {{-- 昼・夜 --}}
                            <div class="space-y-3">

                                @foreach ($slots as $slot)

                                    @php
                                        $isLunch = $slot->shift_type === 'lunch';

                                        $assignedCount = $slot->shifts->count();
                                        $requiredCount = $slot->required_staff_count;

                                        $isEnough = $assignedCount >= $requiredCount;
                                        $isLocked = $slot->status === 'locked';
                                    @endphp


                                    <div
                                        id="shift-slot-{{ $slot->id }}"
                                        class="
                                            rounded-xl border p-4
                                            {{ $isEnough
                                                ? 'border-green-200 bg-green-50'
                                                : 'border-red-200 bg-red-50' }}
                                        "
                                    >

                                        {{-- 枠ヘッダー --}}
                                        <div class="flex items-start justify-between gap-3">

                                            <div class="min-w-0">

                                                <div class="flex flex-wrap items-center gap-2">

                                                    {{-- 昼夜 --}}
                                                    <span
                                                        class="
                                                            rounded-full px-2.5 py-1 text-xs font-bold
                                                            {{ $isLunch
                                                                ? 'bg-amber-100 text-amber-800'
                                                                : 'bg-blue-100 text-blue-700' }}
                                                        "
                                                    >
                                                        {{ $isLunch ? '昼営業' : '夜営業' }}
                                                    </span>


                                                    {{-- 状態 --}}
                                                    @if ($slot->status === 'draft')

                                                        <span class="rounded-full bg-yellow-100 px-2.5 py-1 text-xs font-bold text-yellow-800">
                                                            下書き
                                                        </span>

                                                    @elseif ($slot->status === 'published')

                                                        <span class="rounded-full bg-violet-100 px-2.5 py-1 text-xs font-bold text-violet-700">
                                                            公開済み
                                                        </span>

                                                    @elseif ($slot->status === 'locked')

                                                        <span class="rounded-full bg-gray-200 px-2.5 py-1 text-xs font-bold text-gray-700">
                                                            確定済み
                                                        </span>

                                                    @endif

                                                </div>


                                                {{-- 時間 --}}
                                                <div class="mt-2 text-base font-bold text-gray-900">
                                                    {{ \Carbon\Carbon::parse($slot->start_time)->format('H:i') }}

                                                    <span class="mx-1 font-medium text-gray-400">
                                                        〜
                                                    </span>

                                                    {{ \Carbon\Carbon::parse($slot->end_time)->format('H:i') }}
                                                </div>

                                            </div>


                                            {{-- 充足状況 --}}
                                            @if ($isEnough)

                                                <div class="shrink-0 text-right">
                                                    <div class="text-xs font-bold text-green-700">
                                                        ✓ 充足
                                                    </div>

                                                    <div class="mt-0.5 text-sm font-bold text-gray-800">
                                                        {{ $assignedCount }}/{{ $requiredCount }}
                                                    </div>
                                                </div>

                                            @else

                                                <div class="shrink-0 text-right">
                                                    <div class="text-xs font-bold text-red-600">
                                                        ⚠ 不足
                                                    </div>

                                                    <div class="mt-0.5 text-sm font-bold text-red-700">
                                                        {{ $assignedCount }}/{{ $requiredCount }}
                                                    </div>
                                                </div>

                                            @endif

                                        </div>


                                        {{-- 必要人数 --}}
                                        @if (! $isLocked)

                                            <form
                                                method="POST"
                                                action="/admin/shift-slots/{{ $slot->id }}/required-count"
                                                class="mt-4 flex items-center gap-2 border-t border-black/5 pt-3"
                                            >
                                                @csrf

                                                <label class="text-xs font-semibold text-gray-500">
                                                    必要人数
                                                </label>

                                                <input
                                                    type="number"
                                                    name="required_staff_count"
                                                    value="{{ $slot->required_staff_count }}"
                                                    min="1"
                                                    max="20"
                                                    class="w-16 rounded-lg border-gray-300 bg-white px-2 py-1.5 text-center text-sm shadow-sm"
                                                >

                                                <button
                                                    type="submit"
                                                    class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 transition hover:bg-gray-50"
                                                >
                                                    更新
                                                </button>

                                            </form>

                                        @endif


                                        {{-- 担当スタッフ --}}
                                        <div class="mt-4">

                                            <p class="mb-2 text-xs font-bold text-gray-500">
                                                担当スタッフ
                                            </p>


                                            <div class="space-y-2">

                                                @foreach ($slot->shifts as $shift)

                                                    <div class="flex items-center justify-between gap-3 rounded-lg bg-white px-3 py-2.5 ring-1 ring-black/5">

                                                        <div class="min-w-0">
                                                            <span class="font-semibold text-gray-800">
                                                                {{ $shift->user->name }}
                                                            </span>
                                                        </div>


                                                        @if (! $isLocked)

                                                            <form
                                                                method="POST"
                                                                action="/admin/shifts/{{ $shift->id }}"
                                                            >
                                                                @csrf
                                                                @method('DELETE')

                                                                <button
                                                                    type="submit"
                                                                    onclick="return confirm('{{ $shift->user->name }}さんの割当を削除しますか？')"
                                                                    class="shrink-0 rounded-lg border border-red-200 bg-white px-2.5 py-1.5 text-xs font-bold text-red-600 transition hover:bg-red-50"
                                                                >
                                                                    削除
                                                                </button>

                                                            </form>

                                                        @endif

                                                    </div>

                                                @endforeach


                                                {{-- 未割当 --}}
                                                @for ($i = $assignedCount; $i < $requiredCount; $i++)

                                                    <div class="rounded-lg border border-dashed border-red-300 bg-white/70 px-3 py-2.5 text-sm font-semibold text-red-600">
                                                        ＋ 未割当
                                                    </div>

                                                @endfor

                                            </div>

                                        </div>


                                        {{-- 手動割当 --}}
                                        @if (! $isLocked && $assignedCount < $requiredCount)

                                            <form
                                                method="POST"
                                                action="/admin/shifts/{{ $slot->id }}/assign"
                                                class="mt-3 rounded-lg bg-white/70 p-3 ring-1 ring-black/5"
                                            >
                                                @csrf

                                                <label class="mb-2 block text-xs font-bold text-gray-500">
                                                    スタッフを手動で追加
                                                </label>

                                                <div class="grid gap-2 sm:grid-cols-[minmax(220px,1fr)_auto]">

                                                    <select
                                                        name="user_id"
                                                        class="block w-full rounded-xl border-gray-300 bg-white px-3 py-3 text-base font-semibold text-gray-800 shadow-sm focus:border-blue-400 focus:ring-blue-400"
                                                    >
                                                        @foreach ($staffUsers as $staff)
                                                            <option value="{{ $staff->id }}">
                                                                {{ $staff->name }}
                                                            </option>
                                                        @endforeach
                                                    </select>

                                                    <button
                                                        type="submit"
                                                            class="w-full rounded-xl bg-slate-800 px-5 py-3 text-sm font-bold text-white transition hover:bg-slate-700 sm:w-auto"                                                    >
                                                        追加
                                                    </button>

                                                </div>
                                            </form>

                                        @endif


                                        {{-- 確定済み --}}
                                        @if ($isLocked)

                                            <div class="mt-4 border-t border-black/5 pt-3">
                                                <p class="text-xs font-semibold text-gray-500">
                                                    🔒 確定済みのため編集できません
                                                </p>
                                            </div>
                                            <a href="{{ route('admin.shifts.locked.edit', $slot) }}"
                                            class="mt-2 flex items-center justify-center w-full px-4 py-3 rounded-lg bg-amber-100 text-amber-800 font-semibold text-sm hover:bg-amber-200 transition">
                                                ✏️ 個別変更
                                            </a>

                                        @endif

                                    </div>

                                @endforeach

                            </div>

                        </section>

                    @empty

                        <div class="rounded-xl bg-gray-50 px-4 py-10 text-center">

                            <p class="font-semibold text-gray-600">
                                勤務枠がまだ生成されていません。
                            </p>

                            <p class="mt-1 text-sm text-gray-400">
                                上の「STEP 1 勤務枠を生成」から作成できます。
                            </p>

                        </div>

                    @endforelse

                </div>
            </section>
        </div>
    </div>

    <div class="mt-12">
        {{-- LINE通知管理 --}}
        <section class="mt-5 rounded-2xl border border-gray-200 bg-white shadow-sm">
            <div class="px-4 py-5 sm:px-6 sm:py-6">

                {{-- 見出し --}}
                <div class="mb-5">
                    <p class="text-xs font-medium text-gray-500">
                        LINE NOTIFICATIONS
                    </p>

                    <h3 class="mt-0.5 text-lg font-bold text-gray-900">
                        LINE通知管理
                    </h3>

                    <p class="mt-1 text-sm leading-relaxed text-gray-500">
                        スタッフのLINE連携状況と通知テストを確認できます。
                    </p>
                </div>


                {{-- スタッフ別LINE連携状況 --}}
                <div class="divide-y divide-gray-100">

                    @foreach ($staffUsers as $staff)

                        <div class="flex items-center justify-between gap-3 py-3 first:pt-0">

                            {{-- スタッフ --}}
                            <div class="min-w-0">

                                <div class="font-bold text-gray-900">
                                    {{ $staff->name }}
                                </div>

                                @if ($staff->line_user_id)

                                    <div class="mt-1 flex items-center gap-1.5 text-xs font-bold text-green-600">

                                        <span class="inline-block h-2 w-2 rounded-full bg-green-500"></span>

                                        LINE連携済み
                                    </div>

                                @else

                                    <div class="mt-1 flex items-center gap-1.5 text-xs font-medium text-gray-400">

                                        <span class="inline-block h-2 w-2 rounded-full bg-gray-300"></span>

                                        未連携
                                    </div>

                                @endif

                            </div>


                            {{-- テスト通知 --}}
                            @if ($staff->line_user_id)

                                <form
                                    method="POST"
                                    action="/admin/users/{{ $staff->id }}/test-line"
                                >
                                    @csrf

                                    <button
                                        type="submit"
                                        onclick="return confirm('{{ $staff->name }}さんへテスト通知を送信しますか？')"
                                        class="shrink-0 rounded-lg border border-green-200 bg-green-50 px-3 py-2 text-xs font-bold text-green-700 transition hover:bg-green-100"
                                    >
                                        テスト通知
                                    </button>
                                </form>

                            @else

                                <span class="shrink-0 rounded-lg bg-gray-100 px-3 py-2 text-xs font-medium text-gray-400">
                                    通知不可
                                </span>

                            @endif

                        </div>

                    @endforeach

                </div>


                {{-- 明日の勤務通知 --}}
                <div class="mt-5 border-t border-gray-100 pt-5">

                    <div class="rounded-xl border border-green-100 bg-green-50 p-4">

                        <div class="sm:flex sm:items-center sm:justify-between sm:gap-4">

                            <div>
                                <p class="text-xs font-bold text-green-600">
                                    TOMORROW
                                </p>

                                <h4 class="mt-1 font-bold text-gray-900">
                                    明日の勤務者へ通知
                                </h4>

                                <p class="mt-1 text-sm leading-relaxed text-gray-500">
                                    明日のシフト対象者へLINEで勤務のお知らせを送信します。
                                </p>
                            </div>


                            <form
                                method="POST"
                                action="/admin/send-tomorrow-reminders"
                                class="mt-4 sm:mt-0"
                            >
                                @csrf

                                <button
                                    type="submit"
                                    onclick="return confirm('明日のシフト対象者へLINE通知を送信しますか？')"
                                    class="w-full whitespace-nowrap rounded-lg bg-green-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-green-700 sm:w-auto"
                                >
                                    通知を送信
                                </button>
                            </form>

                        </div>

                    </div>

                </div>

            </div>
        </section>
    </div>
</x-app-layout>