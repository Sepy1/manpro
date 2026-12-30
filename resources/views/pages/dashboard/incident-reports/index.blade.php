@extends('layouts.admin')

@section('admin-content')
    <x-common.page-breadcrumb pageTitle="Insiden Report Form" />

    <div class="flex h-full w-full min-h-0 flex-1 flex-col gap-4"
        x-data="{ showCreateModal: @js($errors->any() || request()->boolean('open_create')) }"
        @keydown.escape.window="showCreateModal = false">
        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-900/20 dark:text-emerald-200">{{ session('status') }}</div>
        @endif

        <x-dashboard.accent-card accent-index="3" shell-overflow="visible" class="flex h-full w-full min-h-0 flex-1 flex-col" padding="p-5 lg:p-6">
            <div class="mb-4 flex flex-col gap-3 lg:flex-row lg:flex-wrap lg:items-center lg:justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Daftar Laporan Insiden</h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Catat, pantau, dan perbarui penanganan setiap insiden.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <form method="GET" class="flex flex-wrap gap-2">
                        <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nomor, judul, pelapor, lokasi..." class="h-10 min-w-[230px] rounded-lg border border-gray-300 bg-transparent px-3 py-2 text-sm dark:border-gray-700 dark:text-white/90" />
                        <select name="status" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 py-2 text-sm dark:border-gray-700 dark:bg-slate-900 dark:text-white/90">
                            <option value="">Semua status</option>
                            @foreach (['dilaporkan' => 'Dilaporkan', 'ditangani' => 'Ditangani', 'selesai' => 'Selesai', 'ditutup' => 'Ditutup'] as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach
                        </select>
                        <button class="inline-flex h-10 items-center rounded-lg border border-brand-500 px-4 text-sm font-medium text-brand-600 hover:bg-brand-50 dark:border-brand-400 dark:text-white/90 dark:hover:bg-brand-500/10">Cari</button>
                    </form>
                    <button type="button" @click="showCreateModal = true" class="inline-flex h-10 items-center rounded-lg bg-sky-600 px-4 text-sm font-semibold text-white shadow-md shadow-sky-900/25 ring-2 ring-sky-500/80 transition-colors hover:bg-sky-700 dark:bg-sky-500 dark:ring-sky-400/70 dark:hover:bg-sky-400">Tambah Insiden</button>
                </div>
            </div>
            <div class="min-h-0 flex-1 w-full overflow-auto">
                <table class="w-full min-w-[1050px] border-separate border-spacing-0 text-left">
                    <thead class="[&_th]:sticky [&_th]:top-0 [&_th]:z-10 [&_th]:border-b [&_th]:border-gray-200 [&_th]:bg-white dark:[&_th]:border-gray-800 dark:[&_th]:bg-slate-900">
                        <tr>
                            <th class="px-3 py-3 text-[11px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Nomor / Waktu</th><th class="px-3 py-3 text-[11px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Insiden</th><th class="px-3 py-3 text-[11px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Pelapor / Lokasi</th><th class="px-3 py-3 text-[11px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Prioritas</th><th class="px-3 py-3 text-[11px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Status</th><th class="px-3 py-3 text-right text-[11px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($reports as $report)
                            @php
                                $priorityClass = match($report->priority) { 'kritis' => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-300', 'tinggi' => 'bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-300', 'sedang' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300', default => 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300' };
                                $statusClass = match($report->status) { 'selesai', 'ditutup' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300', 'ditangani' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300', default => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300' };
                            @endphp
                            <tr class="hover:bg-gray-50 dark:hover:bg-white/[0.02]">
                                <td class="px-5 py-4"><div class="font-semibold text-gray-900 dark:text-white">{{ $report->report_number }}</div><div class="mt-1 text-xs text-gray-500">{{ $report->incident_at->format('d/m/Y H:i') }}</div></td>
                                <td class="px-5 py-4"><div class="font-medium text-gray-800 dark:text-gray-200">{{ $report->title }}</div><div class="mt-1 text-xs text-gray-500">{{ $report->incidentCategory?->name ?? $report->category }} · Downtime: {{ $report->has_downtime ? $report->downtime_duration.' '.($report->downtime_unit ?: 'menit') : 'Tidak' }}</div>@if($report->evidence_path)<a href="{{ route('admin.incident-reports.evidence', $report) }}" data-no-transition class="mt-1 inline-block text-xs font-medium text-sky-600 hover:underline dark:text-sky-400">Lihat lampiran</a>@endif</td>
                                <td class="px-5 py-4 text-sm text-gray-700 dark:text-gray-300"><div>{{ $report->reporter_name }}</div><div class="mt-1 text-xs text-gray-500">{{ $report->location ?: '-' }}</div></td>
                                <td class="px-5 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $priorityClass }}">{{ ucfirst($report->priority) }}</span></td>
                                <td class="px-5 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusClass }}">{{ ucfirst($report->status) }}</span></td>
                                <td class="px-5 py-4"><div class="flex justify-end gap-2"><a href="{{ route('admin.incident-reports.edit', $report) }}" class="rounded-lg border border-brand-500 px-3 py-1.5 text-xs font-medium text-brand-600 dark:text-brand-300">Edit</a><form method="POST" action="{{ route('admin.incident-reports.destroy', $report) }}" onsubmit="return confirm('Hapus laporan insiden ini?')">@csrf @method('DELETE')<button class="rounded-lg border border-red-400 px-3 py-1.5 text-xs font-medium text-red-600 dark:text-red-300">Hapus</button></form></div></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-12 text-center text-sm text-gray-500">Belum ada laporan insiden.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($reports->hasPages()) <div class="mt-4 border-t border-gray-200 pt-3 dark:border-gray-800">{{ $reports->links() }}</div> @endif
        </x-dashboard.accent-card>

        @include('pages.dashboard.incident-reports.create-modal')
    </div>
@endsection
