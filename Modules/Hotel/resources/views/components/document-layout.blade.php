@props(['client', 'setting', 'forPdf' => false, 'title'])
{{--
    Shell for printable hotel documents (bill, receipt). Plain HTML + inline CSS so
    the same file renders in the browser (print page) and in dompdf (PDF).
    Expects: $client, $setting, $forPdf, $title; slots: toolbar (screen only), default.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: {{ $forPdf ? "'DejaVu Sans', sans-serif" : "'Noto Sans Bengali', 'Hind Siliguri', system-ui, sans-serif" }}; color: #0f172a; font-size: 12px; margin: 0; background: {{ $forPdf ? '#fff' : '#f1f5f9' }}; }
        .page { max-width: 760px; margin: {{ $forPdf ? '0' : '24px auto' }}; background: #fff; padding: 32px; {{ $forPdf ? '' : 'box-shadow: 0 1px 3px rgba(0,0,0,.08); border-radius: 12px;' }} }
        .head { width: 100%; border-bottom: 2px solid #0f172a; padding-bottom: 12px; margin-bottom: 16px; }
        .head td { vertical-align: top; }
        .brand { font-size: 20px; font-weight: bold; }
        .muted { color: #64748b; }
        .doc-title { font-size: 16px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; text-align: right; }
        table { border-collapse: collapse; }
        .lines { width: 100%; margin-top: 12px; }
        .lines th { text-align: left; font-size: 10px; text-transform: uppercase; color: #64748b; border-bottom: 1px solid #cbd5e1; padding: 6px 4px; }
        .lines td { padding: 6px 4px; border-bottom: 1px solid #f1f5f9; }
        .num { text-align: right; white-space: nowrap; }
        .totals { width: 50%; margin-left: 50%; margin-top: 12px; }
        .totals td { padding: 4px; }
        .totals .grand td { font-size: 14px; font-weight: bold; border-top: 2px solid #0f172a; }
        .stamp { display: inline-block; border: 2px solid #e11d48; color: #e11d48; padding: 4px 10px; font-weight: bold; text-transform: uppercase; }
        .footer { margin-top: 28px; padding-top: 10px; border-top: 1px solid #e2e8f0; color: #64748b; font-size: 11px; white-space: pre-line; }
        .toolbar { max-width: 760px; margin: 16px auto 0; display: flex; gap: 8px; align-items: center; font-family: system-ui, sans-serif; }
        .toolbar a, .toolbar button { font-size: 12px; padding: 6px 12px; border-radius: 8px; border: 1px solid #cbd5e1; background: #fff; color: #0f172a; text-decoration: none; cursor: pointer; }
        .toolbar .primary { background: #0f172a; color: #fff; border-color: #0f172a; }
        @media print { .toolbar { display: none; } body { background: #fff; } .page { box-shadow: none; margin: 0; max-width: none; } }
    </style>
</head>
<body>
    @unless ($forPdf)
        <div class="toolbar">{{ $toolbar ?? '' }}</div>
    @endunless

    <div class="page">
        <table class="head">
            <tr>
                <td>
                    <div class="brand">{{ $client?->name }}</div>
                    <div class="muted">{{ $client?->address }}</div>
                    <div class="muted">{{ $client?->phone }} {{ $client?->email }}</div>
                </td>
                <td class="doc-title">{{ $title }}</td>
            </tr>
        </table>

        {{ $slot }}

        @if ($setting->invoice_footer)
            <div class="footer">{{ $setting->invoice_footer }}</div>
        @endif
    </div>
</body>
</html>
