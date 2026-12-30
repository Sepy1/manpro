<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Log Akses User</title>
    <style>
        @page { margin: 24px 28px 34px; }
        body { font-family: DejaVu Sans, sans-serif; color: #172033; font-size: 8px; margin: 0; }
        h1 { font-size: 18px; margin: 0 0 3px; }
        .meta { color: #64748b; margin-bottom: 12px; }
        .filters { background: #f1f5f9; border: 1px solid #dbe3ed; padding: 7px 9px; margin-bottom: 12px; }
        table { border-collapse: collapse; table-layout: fixed; width: 100%; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th { background: #0f4c81; color: white; padding: 6px 4px; text-align: left; }
        td { border-bottom: 1px solid #dbe3ed; padding: 5px 4px; vertical-align: top; word-wrap: break-word; }
        tbody tr:nth-child(even) { background: #f8fafc; }
        .muted { color: #64748b; font-size: 7px; }
        .empty { padding: 28px; text-align: center; }
        .footer { position: fixed; bottom: -22px; right: 0; color: #64748b; font-size: 7px; }
        .footer .page:after { content: counter(page); }
    </style>
</head>
<body>
    <div class="footer">Halaman <span class="page"></span></div>
    <h1>Log Akses User</h1>
    <div class="meta">Dibuat {{ $generatedAt->format('d/m/Y H:i:s') }} - {{ number_format($logs->count()) }} data</div>
    @php $activeFilters = collect($filters)->filter(fn ($value) => $value !== null && $value !== ''); @endphp
    <div class="filters"><strong>Filter:</strong> {{ $activeFilters->isEmpty() ? 'Semua data' : $activeFilters->map(fn ($value, $key) => str_replace('_', ' ', ucfirst($key)).': '.$value)->implode(' | ') }}</div>
    <table>
        <thead><tr><th style="width:13%">Waktu</th><th style="width:13%">User / Status</th><th style="width:16%">Perangkat</th><th style="width:14%">Sumber</th><th style="width:16%">Aktivitas</th><th style="width:28%">Pesan</th></tr></thead>
        <tbody>
        @forelse ($logs as $log)
            <tr>
                <td>{{ $log->event_date?->format('d/m/Y') ?? '-' }}<br>{{ $log->event_clock ?? '-' }} {{ $log->timezone }}</td>
                <td>{{ $log->username }}<div class="muted">{{ $log->status }}</div></td>
                <td>{{ $log->device_name }}<div class="muted">{{ $log->device_id }} - {{ $log->vendor }}</div></td>
                <td>{{ $log->source_ip }}<div class="muted">{{ $log->source_interface }}</div></td>
                <td>{{ $log->method }} / {{ $log->action }}<div class="muted">{{ $log->event_type }}</div></td>
                <td>{{ $log->message }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="empty">Tidak ada log akses user yang sesuai filter.</td></tr>
        @endforelse
        </tbody>
    </table>
</body>
</html>
