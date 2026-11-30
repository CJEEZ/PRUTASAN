<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $report['label'] }} report</title>
    <style>
        @page {
            margin: 13mm 12mm 17mm;
        }

        body {
            color: #17211b;
            font-family: DejaVu Sans, sans-serif;
            font-size: 8pt;
        }

        h1 {
            color: #166534;
            font-size: 18pt;
            margin: 0;
        }

        .meta {
            color: #52615a;
            margin: 5px 0 14px;
        }

        .record {
            border: 1px solid #d5e0d8;
            margin-bottom: 10px;
            page-break-inside: avoid;
        }

        .record-title {
            background: #edf5ef;
            border-bottom: 1px solid #d5e0d8;
            color: #14532d;
            font-size: 9pt;
            font-weight: bold;
            padding: 6px 8px;
        }

        table {
            border-collapse: collapse;
            table-layout: fixed;
            width: 100%;
        }

        th,
        td {
            border-bottom: 1px solid #e7ece8;
            padding: 4px 6px;
            text-align: left;
            vertical-align: top;
            overflow-wrap: anywhere;
        }

        th {
            color: #52615a;
            font-weight: bold;
            width: 15%;
        }

        td {
            width: 35%;
        }

        .empty {
            color: #68756e;
            padding: 16px 8px;
        }

        .footer {
            bottom: -10mm;
            color: #68756e;
            font-size: 7pt;
            position: fixed;
            right: 0;
        }
    </style>
</head>
<body>
    <h1>{{ $report['label'] }} report</h1>
    <p class="meta">
        {{ config('app.name') }} |
        {{ $startDate }} to {{ $endDate }} |
        {{ count($rows) }} records |
        Generated {{ $generatedAt->format('Y-m-d H:i:s') }}
    </p>

    @forelse($rows as $rowIndex => $row)
        <section class="record">
            <div class="record-title">
                Record {{ $rowIndex + 1 }}
                @if(isset($row[0]) && $row[0] !== '')
                    — {{ $report['columns'][0] }}: {{ $row[0] }}
                @endif
            </div>
            <table>
                <tbody>
                    @foreach(array_chunk($report['columns'], 2, true) as $fields)
                        <tr>
                            @foreach($fields as $columnIndex => $column)
                                <th>{{ $column }}</th>
                                <td>{{ $row[$columnIndex] ?? '—' }}</td>
                            @endforeach
                            @if(count($fields) === 1)
                                <th></th>
                                <td></td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @empty
        <p class="empty">No records were found for this date range.</p>
    @endforelse

    <div class="footer">{{ $report['label'] }} report</div>
</body>
</html>
