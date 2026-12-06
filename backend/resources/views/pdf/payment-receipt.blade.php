<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payment Receipt - {{ $payment->reference_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; font-size: 12px; margin: 24px; }
        .header { border-bottom: 2px solid #0f172a; padding-bottom: 12px; margin-bottom: 20px; }
        .brand { font-size: 20px; font-weight: bold; color: #0f172a; margin: 0; }
        .subtitle { color: #475569; font-size: 11px; margin-top: 4px; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 10px; font-weight: bold; text-transform: uppercase; }
        .badge-completed { background: #dcfce7; color: #166534; }
        .badge-voided { background: #fee2e2; color: #991b1b; }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .meta-table td { padding: 6px 4px; vertical-align: top; }
        .meta-label { color: #64748b; font-size: 10px; text-transform: uppercase; letter-spacing: 0.04em; }
        .meta-val { font-weight: bold; font-size: 12px; margin-top: 2px; }
        .items-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .items-table th { background: #f1f5f9; text-align: left; padding: 8px; font-size: 11px; border-bottom: 1px solid #cbd5e1; }
        .items-table td { padding: 9px 8px; border-bottom: 1px solid #e2e8f0; }
        .right { text-align: right; }
        .summary { width: 55%; margin-left: auto; margin-top: 16px; border-collapse: collapse; }
        .summary td { padding: 5px 8px; }
        .summary .total { font-size: 14px; font-weight: bold; border-top: 2px solid #0f172a; padding-top: 8px; }
        .void-box { margin-top: 18px; padding: 10px; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
        .footer { margin-top: 32px; border-top: 1px solid #e2e8f0; padding-top: 10px; font-size: 10px; color: #64748b; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <table style="width: 100%;">
            <tr>
                <td>
                    <p class="brand">{{ $library['library_name'] ?? 'LibraCore Institutional Library' }}</p>
                    <p class="subtitle">{{ $library['address'] ?? '' }} &middot; {{ $library['contact_email'] ?? '' }}</p>
                </td>
                <td class="right">
                    <div style="font-size: 15px; font-weight: bold;">OFFICIAL PAYMENT RECEIPT</div>
                    <div style="margin-top: 4px;">
                        <span class="badge {{ $payment->status->value === 'voided' ? 'badge-voided' : 'badge-completed' }}">
                            {{ strtoupper($payment->status->value) }}
                        </span>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <table class="meta-table">
        <tr>
            <td style="width: 50%;">
                <div class="meta-label">Receipt / Reference Number</div>
                <div class="meta-val">{{ $payment->reference_number }}</div>
            </td>
            <td style="width: 50%;">
                <div class="meta-label">Payment Date</div>
                <div class="meta-val">{{ $payment->paid_at?->format('F j, Y g:i A') ?? 'N/A' }}</div>
            </td>
        </tr>
        <tr>
            <td>
                <div class="meta-label">Member</div>
                <div class="meta-val">{{ $payment->fine?->member?->full_name ?? 'N/A' }} ({{ $payment->fine?->member?->member_number ?? '' }})</div>
            </td>
            <td>
                <div class="meta-label">Payment Method &amp; Processed By</div>
                <div class="meta-val">{{ strtoupper(str_replace('_', ' ', $payment->method->value)) }} &middot; {{ $payment->receivedByUser?->name ?? 'System' }}</div>
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th>Fine ID</th>
                <th>Description / Book Title</th>
                <th>Reason</th>
                <th class="right">Amount Paid ({{ $currencyCode }})</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>#{{ $payment->fine_id }}</td>
                <td>{{ $payment->fine?->borrowing?->copy?->book?->title ?? 'Library Fine Settlement' }}</td>
                <td>{{ ucfirst($payment->fine?->reason?->value ?? 'overdue') }}</td>
                <td class="right">{{ $currencySymbol }}{{ number_format((float) $payment->amount, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <table class="summary">
        <tr>
            <td>Original Fine Assessment</td>
            <td class="right">{{ $currencySymbol }}{{ number_format((float) ($payment->fine?->amount ?? 0), 2) }}</td>
        </tr>
        <tr>
            <td>Total Completed Payments</td>
            <td class="right">{{ $currencySymbol }}{{ number_format((float) ($payment->fine?->totalPaidAmount() ?? 0), 2) }}</td>
        </tr>
        <tr>
            <td class="total">Remaining Balance</td>
            <td class="right total">{{ $currencySymbol }}{{ number_format((float) ($payment->fine?->remainingBalance() ?? 0), 2) }}</td>
        </tr>
    </table>

    @if ($payment->status->value === 'voided')
        <div class="void-box">
            <strong>VOIDED RECEIPT:</strong> Voided on {{ $payment->voided_at?->format('F j, Y g:i A') }}
            by {{ $payment->voidedByUser?->name ?? 'Administrator' }}.
            Reason: {{ $payment->void_reason ?? 'Administrative reversal' }}.
        </div>
    @endif

    <div class="footer">
        Generated by LibraCore Library Management System on {{ now()->format('Y-m-d H:i:s') }} UTC.
        Keep this receipt for your financial records.
    </div>
</body>
</html>
