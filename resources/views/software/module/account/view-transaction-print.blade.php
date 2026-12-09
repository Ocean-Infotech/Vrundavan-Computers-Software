<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Transactions</title>
    <style>
        body { font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif; margin: 20px; color: #111; }
        h1 { text-align: center; margin-bottom: 5px; }
        .meta { text-align: center; font-size: 13px; margin-bottom: 15px; }
        .no-print { text-align: right; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { border: 1px solid #555; padding: 8px; text-align: left; }
        th { background: #f2f4f7; }
        td.amount { text-align: right; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()">Print</button>
        <button onclick="window.close()">Close</button>
    </div>
    <h1>Transactions</h1>
    <div class="meta">
        @if ($filterDate)
            <div><strong>Date:</strong> {{ \Carbon\Carbon::parse($filterDate)->format('d-m-Y') }}</div>
        @endif
        <div><strong>Generated On:</strong> {{ $generatedAt->format('d-m-Y h:i A') }}</div>
    </div>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Income/Expense</th>
                <th>Details</th>
                <th>Amount</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($transactions as $transaction)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($transaction->t_date)->format('Y-m-d') }}</td>
                    <td>{{ ucfirst((string) $transaction->t_type) }}</td>
                    <td>{{ $transaction->t_details !== '' ? $transaction->t_details : '-' }}</td>
                    <td class="amount">{{ (int) $transaction->t_amount }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">No transactions found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
