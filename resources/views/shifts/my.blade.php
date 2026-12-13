<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-bold text-gray-900">
            自分のシフト
        </h2>
    </x-slot>

    <div class="py-5 sm:py-10">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">

            {{-- 月選択 --}}
            <section class="rounded-2xl border border-gray-200 bg-white shadow-sm">
                <form
                    method="GET"
                    action="/my-shifts"
                    class="flex items-end gap-3 px-4 py-4 sm:px-6"
                >
                    <div class="min-w-0 flex-1">
                        <label class="mb-1.5 block text-sm font-semibold text-gray-700">
                            表示する月
                        </label>

                        <input
                            type="month"
                            name="month"
                            value="{{ $targetMonth }}"
                            class="block w-full rounded-lg border-gray-300 bg-white text-base shadow-sm focus:border-blue-400 focus:ring-blue-400"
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


            {{-- シフト一覧 --}}
            <section class="mt-4 rounded-2xl border border-gray-200 bg-white shadow-sm">
                <div class="px-4 py-5 sm:px-6 sm:py-6">

                    <div class="mb-5 flex items-end justify-between gap-4">
                        <div>
                            <p class="text-xs font-medium text-gray-500">
                                MY SCHEDULE
                            </p>

                            <h3 class="mt-0.5 text-lg font-bold text-gray-900">
                                {{ \Carbon\Carbon::parse($targetMonth . '-01')->format('Y年n月') }}
                            </h3>
                        </div>

                        <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-bold text-gray-600">
                            勤務 {{ $shiftsByDate->count() }}日
                        </span>
                    </div>


                    @forelse ($shiftsByDate as $date => $shifts)

                        @php
                            $carbonDate = \Carbon\Carbon::parse($date);
                            $dayOfWeek = ['日','月','火','水','木','金','土'][$carbonDate->dayOfWeek];
                            $isSunday = $carbonDate->dayOfWeek === 0;
                            $isSaturday = $carbonDate->dayOfWeek === 6;
                        @endphp

                        <div class="border-t border-gray-100 py-4 first:border-t-0 first:pt-0 last:pb-0">

                            {{-- 日付 --}}
                            <div class="mb-2.5 flex items-baseline gap-2">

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


                            {{-- その日の勤務 --}}
                            <div class="space-y-2">

                                @foreach ($shifts as $shift)

                                    @php
                                        $isLunch = $shift->shiftSlot->shift_type === 'lunch';
                                    @endphp

                                    <div
                                        class="
                                            rounded-xl border px-4 py-3.5
                                            {{ $isLunch
                                                ? 'border-amber-100 bg-amber-50'
                                                : 'border-blue-100 bg-blue-50' }}
                                        "
                                    >
                                        <div class="flex items-center justify-between gap-3">

                                            <div class="min-w-0">

                                                {{-- 昼・夜 --}}
                                                <div class="flex items-center gap-2">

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


                                                    {{-- 公開状態 --}}
                                                    @if ($shift->shiftSlot->status === 'locked')
                                                        <span class="text-xs font-semibold text-gray-500">
                                                            確定
                                                        </span>
                                                    @elseif ($shift->shiftSlot->status === 'published')
                                                        <span class="text-xs font-semibold text-green-600">
                                                            公開中
                                                        </span>
                                                    @endif

                                                </div>


                                                {{-- 時間 --}}
                                                <div class="mt-2 text-lg font-bold tracking-tight text-gray-900">
                                                    {{ \Carbon\Carbon::parse($shift->shiftSlot->start_time)->format('H:i') }}
                                                    <span class="mx-1 text-sm font-medium text-gray-400">
                                                        〜
                                                    </span>
                                                    {{ \Carbon\Carbon::parse($shift->shiftSlot->end_time)->format('H:i') }}
                                                </div>

                                            </div>
                                        </div>
                                    </div>

                                @endforeach

                            </div>

                        </div>

                    @empty

                        <div class="rounded-xl bg-gray-50 px-4 py-10 text-center">
                            <p class="text-sm font-medium text-gray-500">
                                この月のシフトはありません。
                            </p>
                        </div>

                    @endforelse

                </div>
            </section>


            {{-- 補足 --}}
            <p class="mt-4 px-1 text-xs leading-relaxed text-gray-400">
                公開済み・確定済みのシフトが表示されます。
            </p>

        </div>
    </div>
</x-app-layout>