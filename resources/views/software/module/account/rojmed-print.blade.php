<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Rojmed - {{ \Carbon\Carbon::parse($filterDate)->format('d-m-Y') }}</title>
    <style>
        body { font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif; margin: 20px; color: #111; }
        h1 { text-align: center; margin-bottom: 5px; }
        .meta { text-align: center; font-size: 13px; margin-bottom: 15px; }
        .no-print { text-align: right; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; margin-bottom: 18px; }
        th, td { border: 1px solid #555; padding: 7px 8px; }
        th { background: #f2f4f7; text-align: center; }
        td.amount { text-align: right; }
        .income-head { background: #d1e7dd; }
        .expense-head { background: #f8d7da; }
        .balance-row td { background: #f2f2f2; }
        .total-row td { font-weight: bold; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
@php
    $maxRows = max($incomeRows->count() + 1, $expenseRows->count());
@endphp
    <div class="no-print">
        <button onclick="window.print()">Print</button>
        <button onclick="window.close()">Close</button>
    </div>
    <h1>Rojmed</h1>
    <div class="meta">
        <div><strong>Date:</strong> {{ \Carbon\Carbon::parse($filterDate)->format('d-m-Y') }}</div>
        <div><strong>Generated On:</strong> {{ $generatedAt->format('d-m-Y h:i A') }}</div>
    </div>

    <table>
        <thead>
            <tr>
                <th colspan="2" class="income-head">Income</th>
                <th colspan="2" class="expense-head">Expense</th>
            </tr>
            <tr>
                <th>Amount</th>
                <th>Details</th>
                <th>Amount</th>
                <th>Details</th>
            </tr>
        </thead>
        <tbody>
            @for ($i = 0; $i < $maxRows; $i++)
                @php
                    if ($i === 0) {
                        $incAmount = $previousBalance;
                        $incDetails = 'Balance';
                    } else {
                        $incRow = $incomeRows->get($i - 1);
                        $incAmount = $incRow->amount ?? null;
                        $incDetails = $incRow->details ?? null;
                    }
                    $expRow = $expenseRows->get($i);
                    $expAmount = $expRow->amount ?? null;
                    $expDetails = $expRow->details ?? null;
                @endphp
                <tr>
                    <td class="amount">{{ $incAmount !== null ? number_format((float) $incAmount, 0, '.', '') : '' }}</td>
                    <td>{{ $incDetails }}</td>
                    <td class="amount">{{ $expAmount !== null ? number_format((float) $expAmount, 0, '.', '') : '' }}</td>
                    <td>{{ $expDetails }}</td>
                </tr>
            @endfor
            <tr class="balance-row">
                <td></td>
                <td></td>
                <td class="amount">{{ number_format((float) $currentBalance, 0, '.', '') }}</td>
                <td>Balance</td>
            </tr>
            <tr class="total-row">
                <td class="amount">{{ number_format((float) $incomeSideTotal, 0, '.', '') }}</td>
                <td>Total</td>
                <td class="amount">{{ number_format((float) $expenseSideTotal, 0, '.', '') }}</td>
                <td>Total</td>
            </tr>
        </tbody>
    </table>

    <table>
        <thead>
            <tr>
                <th>Rs. Note</th>
                <th>Total Note</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            @php $grand = 0; @endphp
            @foreach ($noteDenominations as $note)
                @php
                    $saved = $savedDenominations[$note] ?? null;
                    $count = (int) ($saved->note_count ?? 0);
                    $total = (float) ($saved->total ?? ($note * $count));
                    $grand += $total;
                @endphp
                <tr>
                    <td class="amount">{{ $note }}</td>
                    <td class="amount">{{ $count }}</td>
                    <td class="amount">{{ number_format($total, 0, '.', '') }}</td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="2">Grand Total</td>
                <td class="amount">{{ number_format($grand, 0, '.', '') }}</td>
            </tr>
        </tbody>
    </table>
</body>
</html>
