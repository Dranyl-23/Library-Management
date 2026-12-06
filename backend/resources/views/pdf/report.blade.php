<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>LibraCore {{ ucfirst($type) }} Report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; font-size: 10px; margin: 16px; }
        .header { border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 14px; }
        .title { font-size: 16px; font-weight: bold; margin: 0; }
        .meta { color: #475569; font-size: 10px; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th { background: #1e293b; color: #ffffff; text-align: left; padding: 6px; font-size: 9px; text-transform: uppercase; }
        td { padding: 5px 6px; border-bottom: 1px solid #e2e8f0; word-break: break-word; }
        tr:nth-child(even) td { background: #f8fafc; }
        .footer { margin-top: 16px; font-size: 9px; color: #64748b; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <p class="title">{{ $library['library_name'] ?? 'LibraCore Institutional Library' }} — {{ ucfirst($type) }} Report</p>
        <p class="meta">
            Generated: {{ now()->format('Y-m-d H:i:s') }} UTC
            @if ($from || $to)
                &middot; Date Range: {{ $from ?? 'Start' }} to {{ $to ?? 'Present' }}
            @endif
            &middot; Records: {{ count($rows) }}
        </p>
    </div>

    <table>
        <thead>
            <tr>
                @foreach ($headers as $header)
                    <th>{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($headers) }}" style="text-align: center; padding: 14px; color: #64748b;">
                        No records match the selected report filters.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        LibraCore Library Management System &middot; Confidential Operational Report
    </div>
</body>
</html>
