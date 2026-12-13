<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>{{ $targetMonth }} シフト一覧</title>

    <style>
        body {
            font-family: sans-serif;
            color: #111;
            margin: 24px;
        }

        h1 {
            font-size: 24px;
            margin-bottom: 16px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        th, td {
            border: 1px solid #333;
            padding: 8px;
            vertical-align: top;
        }

        th {
            background: #eee;
        }

        .date {
            width: 25%;
            font-weight: bold;
            background: #f7f7f7;
        }

        .shift-cell {
            width: 37.5%;
        }

        .shift-title {
            font-weight: bold;
            margin-bottom: 4px;
        }

        .unassigned {
            color: #b91c1c;
        }

        .print-button {
            margin-bottom: 16px;
        }

        @media print {
            .print-button {
                display: none;
            }

            body {
                margin: 0;
            }
        }
    </style>
</head>
<body>

    <button class="print-button" onclick="window.print()">
        印刷する
    </button>

    <h1>{{ $targetMonth }} シフト一覧</h1>

    @php
        $weekdays = ['日', '月', '火', '水', '木', '金', '土'];
    @endphp

    <table>
        <thead>
            <tr>
                <th>日付</th>
                <th>昼営業</th>
                <th>夜営業</th>
            </tr>
        </thead>

        <tbody>
            @forelse ($shiftSlots as $date => $slots)

                @php
                    $carbonDate = \Carbon\Carbon::parse($date);
                    $weekday = $weekdays[$carbonDate->dayOfWeek];

                    $lunchSlot = $slots->firstWhere('shift_type', 'lunch');
                    $dinnerSlot = $slots->firstWhere('shift_type', 'dinner');
                @endphp

                <tr>
                    <td class="date">
                        {{ $carbonDate->format('n/j') }}（{{ $weekday }}）
                    </td>

                    <td class="shift-cell">
                        @if ($lunchSlot)
                            @forelse ($lunchSlot->shifts as $shift)
                                <div>{{ $shift->user->name }}</div>
                            @empty
                                <div class="unassigned">未割当</div>
                            @endforelse
                        @else
                            <div>-</div>
                        @endif
                    </td>

                    <td class="shift-cell">
                        @if ($dinnerSlot)
                            @forelse ($dinnerSlot->shifts as $shift)
                                <div>{{ $shift->user->name }}</div>
                            @empty
                                <div class="unassigned">未割当</div>
                            @endforelse
                        @else
                            <div>-</div>
                        @endif
                    </td>
                </tr>

            @empty
                <tr>
                    <td colspan="3">
                        シフトがありません。
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

</body>
</html>