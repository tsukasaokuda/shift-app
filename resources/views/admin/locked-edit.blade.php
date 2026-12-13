<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            確定済みシフトの個別変更
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-2xl mx-auto px-4 sm:px-6">

            <a href="{{ url('/admin?month=' . $targetMonth) }}#shift-slot-{{ $shiftSlot->id }}"
               class="text-sm text-blue-600 hover:underline">
                ← 管理画面に戻る
            </a>

            <div class="mt-4 bg-white shadow-sm rounded-lg p-5 space-y-6">

                {{-- 対象勤務枠 --}}
                <div>
                    <span class="inline-block px-3 py-1 rounded-full bg-amber-100 text-amber-800 text-xs font-semibold">
                        正式確定済み
                    </span>

                    <h3 class="mt-3 text-xl font-bold text-gray-900">
                        {{ \Carbon\Carbon::parse($shiftSlot->work_date)->format('Y年n月j日') }}
                        （{{ ['日', '月', '火', '水', '木', '金', '土'][\Carbon\Carbon::parse($shiftSlot->work_date)->dayOfWeek] }}）
                    </h3>

                    <p class="mt-1 text-gray-600">
                        {{ $shiftSlot->shift_type === 'lunch' ? 'ランチ' : '夜営業' }}
                        {{ substr($shiftSlot->start_time, 0, 5) }}
                        〜
                        {{ substr($shiftSlot->end_time, 0, 5) }}
                    </p>
                </div>

                <div class="bg-amber-50 border border-amber-200 rounded-lg p-3 text-sm text-amber-800">
                    この勤務枠は正式確定済みです。
                    個別変更後も正式確定状態は維持されます。
                </div>

                {{-- 操作結果の表示 --}}
                @if (session('success'))
                    <div role="alert"
                        class="bg-green-50 border border-green-200 rounded-lg p-3 text-sm text-green-800">
                        {{ session('success') }}
                    </div>
                @endif

                @if (session('error'))
                    <div role="alert"
                        class="bg-red-50 border border-red-200 rounded-lg p-3 text-sm text-red-700">
                        {{ session('error') }}
                    </div>
                @endif

                {{-- エラー表示 --}}
                @if ($errors->any())
                    <div class="bg-red-50 border border-red-200 rounded-lg p-3 text-sm text-red-700">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <form method="POST"
                    action="{{ route('admin.shifts.locked.update', $shiftSlot) }}"
                    class="space-y-6"
                    x-data="{
                        selectedIds: @js(array_map('strval', old('staff_selection_present') ? old('user_ids', []) : $assignedUserIds)),
                        originalIds: @js(array_map('strval', $assignedUserIds)),
                        unavailableIds: @js(array_map('strval', $unavailableUserIds)),
                        consent: false,

                        get hasUnavailableAssignment() {
                            return this.selectedIds.some(id =>
                                this.unavailableIds.includes(id)
                                && !this.originalIds.includes(id)
                            );
                        }
                    }"
                    x-effect="if (!hasUnavailableAssignment) consent = false"
                    @submit="if (!window.confirm('正式確定済みのシフトを変更します。よろしいですか？'))
                     $event.preventDefault()">

                    @csrf
                    @method('PATCH')

                    {{-- 変更前の状態 --}}
                    <input type="hidden"
                        name="original_required_staff_count"
                        value="{{ old('original_required_staff_count', $shiftSlot->required_staff_count) }}">

                    <input type="hidden"
                        name="original_user_ids"
                        value="{{ old('original_user_ids', json_encode($assignedUserIds)) }}">

                    {{-- 変更前の状態 --}}
                    <input type="hidden"
                        name="original_required_staff_count"
                        value="{{ old('original_required_staff_count', $shiftSlot->required_staff_count) }}">

                    <input type="hidden"
                        name="original_user_ids"
                        value="{{ old('original_user_ids', json_encode($assignedUserIds)) }}">

                    {{-- 了承対象スタッフの情報 --}}
                    <input type="hidden"
                        name="confirmed_unavailable_user_ids"
                        :value="JSON.stringify(
                            selectedIds
                                .filter(id =>
                                    unavailableIds.includes(id)
                                    && !originalIds.includes(id)
                                )
                                .map(Number)
                        )">

                    {{-- 必要人数 --}}
                    <div>
                        <label for="required_staff_count"
                               class="block font-semibold text-gray-800 mb-2">
                            必要人数
                        </label>

                        <select id="required_staff_count"
                                name="required_staff_count"
                                class="w-full rounded-lg border-gray-300">

                            @for ($i = 1; $i <= 20; $i++)
                                <option value="{{ $i }}"
                                    @selected(old('required_staff_count', $shiftSlot->required_staff_count) == $i)>
                                    {{ $i }}人
                                </option>
                            @endfor

                        </select>
                    </div>

                    {{-- 勤務スタッフ --}}
                    <div>
                        <h4 class="font-semibold text-gray-800 mb-1">
                            勤務スタッフ
                        </h4>

                        <p class="text-sm text-gray-500 mb-3">
                            変更後に勤務するスタッフを選択してください。
                        </p>

                        <input type="hidden" name="staff_selection_present" value="1">

                        <div class="space-y-2">
                            @forelse ($staff as $user)
                                <label class="flex items-center gap-3 border rounded-lg p-4 cursor-pointer hover:bg-gray-50">

                                    <input type="checkbox"
                                        name="user_ids[]"
                                        value="{{ $user->id }}"
                                        x-model="selectedIds"
                                        @change="consent = false"
                                        class="w-5 h-5 rounded border-gray-300 text-blue-600">

                                    <span class="flex-1 font-medium text-gray-800">
                                        {{ $user->name }}
                                    </span>

                                    @if (in_array($user->id, $assignedUserIds))
                                        <span class="text-xs text-green-700 bg-green-100 px-2 py-1 rounded">
                                            現在勤務予定
                                        </span>
                                    @endif

                                    @if (in_array($user->id, $unavailableUserIds))
                                        <span class="text-xs text-red-700 bg-red-100 px-2 py-1 rounded">
                                            出勤不可
                                        </span>
                                    @endif

                                </label>
                            @empty
                                <p class="text-sm text-gray-500">
                                    登録されているスタッフがいません。
                                </p>
                            @endforelse
                        </div>
                    </div>

                    {{-- 変更理由 --}}
                    <div>
                        <label for="reason"
                               class="block font-semibold text-gray-800 mb-2">
                            {{-- 出勤不可スタッフへの例外割当 --}}
                            <div x-show="hasUnavailableAssignment"
                                style="display: none;"
                                class="bg-amber-50 border border-amber-300 rounded-lg p-4 space-y-3">

                                <h4 class="font-semibold text-amber-800">
                                    ⚠️ 出勤不可スタッフへの割当
                                </h4>

                                <p class="text-sm text-amber-800">
                                    出勤不可日として登録されているスタッフが選択されています。
                                    本人の了承を得てから勤務を割り当ててください。
                                </p>

                                <label class="flex items-center gap-3 cursor-pointer">

                                    <input type="checkbox"
                                        name="unavailable_consent"
                                        value="1"
                                        x-model="consent"
                                        :required="hasUnavailableAssignment"
                                        :disabled="!hasUnavailableAssignment"
                                        class="w-5 h-5 rounded border-gray-300 text-amber-600">

                                    <span class="font-semibold text-amber-900">
                                        本人の了承を得ています
                                    </span>

                                </label>
                            </div>
                            変更理由（任意）
                        </label>

                        <textarea id="reason"
                                  name="reason"
                                  rows="3"
                                  maxlength="500"
                                  placeholder="急な欠勤による交代など"
                                  class="w-full rounded-lg border-gray-300">{{ old('reason') }}</textarea>
                    </div>

                    {{-- LINE通知 --}}
                    <label class="flex items-start gap-3 bg-gray-50 border rounded-lg p-4 cursor-pointer">

                        <input type="hidden" name="notify_line" value="0">

                        <input type="checkbox"
                               name="notify_line"
                               value="1"
                               @checked(old('notify_line', 1))
                               class="mt-1 w-5 h-5 rounded border-gray-300 text-blue-600">

                        <span>
                            <span class="block font-semibold text-gray-800">
                                変更対象者にLINE通知を送信する
                            </span>
                            <span class="block mt-1 text-sm text-gray-500">
                                勤務が追加・取り消しされたスタッフにのみ通知します。
                            </span>
                        </span>

                    </label>

                    {{-- 保存ボタン：更新処理の完成後に有効化 --}}
                    <button type="submit"
                            :disabled="hasUnavailableAssignment && !consent"
                            class="w-full py-3 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-semibold transition disabled:opacity-50 disabled:cursor-not-allowed">
                        変更を保存する
                    </button>

                </form>

                <!-- 正式確定後の臨時休業 -->
                <details class="mt-6 rounded-lg border border-red-200 bg-white">

                    <summary class="cursor-pointer px-4 py-4 text-sm font-semibold text-red-700">
                        ⚠️ 臨時休業に変更する
                    </summary>

                    <div class="border-t border-red-200 p-4">

                        <p class="mb-4 text-sm text-gray-600">
                            この勤務枠を休業に変更し、
                            割り当て済みの勤務をすべて取り消します。
                            他の勤務枠には影響しません。
                        </p>

                        <form
                            method="POST"
                            action="{{ route('admin.shifts.locked.close', $shiftSlot) }}"
                            x-data="{ notifyLine: true }"
                            @submit="if (!confirm('この勤務枠を臨時休業に変更します。\n割り当て済みの勤務はすべて取り消されます。\n\nLINE通知：' + (notifyLine ? 'ON' : 'OFF') + '\n\n本当に実行しますか？')) $event.preventDefault()"
                        >
                            @csrf

                            <input
                                type="hidden"
                                name="original_required_staff_count"
                                value="{{ $shiftSlot->required_staff_count }}"
                            >

                            <input
                                type="hidden"
                                name="original_user_ids"
                                value="{{ json_encode(array_map('intval', $assignedUserIds)) }}"
                            >

                            <!-- 勤務取り消し対象者 -->
                            <div class="mb-4 rounded-lg bg-red-50 p-3">

                                <p class="mb-2 text-sm font-semibold text-red-800">
                                    勤務取り消し対象者
                                </p>

                                @forelse ($shiftSlot->shifts as $shift)
                                    <p class="text-sm text-red-700">
                                        ・{{ $shift->user->name ?? '不明なスタッフ' }}
                                    </p>
                                @empty
                                    <p class="text-sm text-gray-600">
                                        現在、勤務スタッフは割り当てられていません。
                                    </p>
                                @endforelse

                            </div>

                            <!-- 休業理由 -->
                            <div class="mb-4">

                                <label
                                    for="close_reason"
                                    class="mb-2 block text-sm font-medium text-gray-700"
                                >
                                    休業理由（任意）
                                </label>

                                <textarea
                                    id="close_reason"
                                    name="reason"
                                    rows="3"
                                    maxlength="500"
                                    class="w-full rounded-lg border-gray-300 text-sm"
                                    placeholder="設備点検、臨時休業など"
                                ></textarea>

                            </div>

                            <!-- LINE通知設定 -->
                            <div class="mb-4">

                                <input type="hidden" name="notify_line" value="0">

                                <label class="flex cursor-pointer items-center gap-2">

                                    <input
                                        type="checkbox"
                                        name="notify_line"
                                        value="1"
                                        x-model="notifyLine"
                                        checked
                                        class="rounded border-gray-300 text-red-600"
                                    >

                                    <span class="text-sm text-gray-700">
                                        対象スタッフにLINE通知する
                                    </span>

                                </label>

                            </div>

                            <!-- 臨時休業確定ボタン -->
                            <button
                                type="submit"
                                class="w-full rounded-lg bg-red-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-red-700"
                            >
                                臨時休業を確定する
                            </button>
                        </form>
                    </div>
                </details>

            </div>
        </div>
    </div>
</x-app-layout>