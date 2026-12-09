<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Early Going</title>
    <style>
        body { font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif; margin: 20px; color: #111; }
        h1 { text-align: center; margin-bottom: 5px; }
        .meta { text-align: center; font-size: 13px; margin-bottom: 15px; }
        .no-print { text-align: right; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { border: 1px solid #555; padding: 8px; text-align: left; }
        th { background: #f2f4f7; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()">Print</button>
        <button onclick="window.close()">Close</button>
    </div>
    <h1>Student Early Going</h1>
    <div class="meta">
        @if (!empty($filterDate))
            <div><strong>Date:</strong> {{ \Carbon\Carbon::parse($filterDate)->format('d-m-Y') }}</div>
        @endif
        <div><strong>Generated On:</strong> {{ $generatedAt->format('d-m-Y h:i A') }}</div>
    </div>
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>GR No</th>
                <th>Student Name</th>
                <th>Date</th>
                <th>Time</th>
                <th>Reason</th>
                <th>Faculty</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($records as $record)
                @php
                    $studentName = $record->student
                        ? trim(($record->student->first_name ?? '') . ' ' . ($record->student->last_name ?? '') . ' ' . ($record->student->father_name ?? ''))
                        : '-';
                @endphp
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $record->gr_no ?: ($record->student->gr_no ?? '-') }}</td>
                    <td>{{ $studentName !== '' ? $studentName : '-' }}</td>
                    <td>{{ $record->date ? \Carbon\Carbon::parse($record->date)->format('d-m-Y') : '-' }}</td>
                    <td>{{ $record->time ? \Carbon\Carbon::parse($record->time)->format('h:i A') : '-' }}</td>
                    <td>{{ $record->reason ?? '-' }}</td>
                    <td>{{ $record->faculty?->name ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align: center;">No early going records found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>

