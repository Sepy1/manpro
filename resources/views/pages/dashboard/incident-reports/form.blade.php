@extends('layouts.admin')

@section('admin-content')
    <x-common.page-breadcrumb pageTitle="{{ $report->exists ? 'Edit Insiden Report' : 'Input Insiden Report' }}" />

    <div class="flex min-h-0 flex-1 flex-col gap-4 overflow-hidden">
        <x-dashboard.accent-card accent-index="3" shell-overflow="hidden" padding="p-0" class="flex min-h-0 flex-1 flex-col">
            <div class="flex min-h-0 flex-1 flex-col p-5 lg:p-6">
            <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ $report->exists ? 'Ubah Laporan Insiden' : 'Form Laporan Insiden' }}</h3>
                    @if ($report->exists)
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Nomor dokumen: <span class="font-mono font-medium text-gray-900 dark:text-white/90">{{ $report->report_number }}</span></p>
                    @else
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Nomor dibuat otomatis saat disimpan: <span class="font-mono">IRF-Jateng-YYYYMMDD-001</span>.</p>
                    @endif
                </div>
                <a href="{{ route('admin.incident-reports.index') }}" data-no-transition class="inline-flex h-10 items-center rounded-lg border-2 border-slate-600 bg-slate-100 px-4 text-sm font-semibold text-slate-900 shadow-sm hover:bg-slate-200 dark:border-slate-500 dark:bg-slate-800 dark:text-gray-50 dark:hover:bg-slate-700">Kembali ke daftar</a>
            </div>

            @if ($errors->any())
                <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900/50 dark:bg-red-900/20 dark:text-red-200"><ul class="list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif

            <div class="min-h-0 flex-1 overflow-y-auto overflow-x-hidden pr-1 [scrollbar-gutter:stable]">
            <form method="POST" enctype="multipart/form-data" action="{{ $report->exists ? route('admin.incident-reports.update', $report) : route('admin.incident-reports.store') }}" class="space-y-5 pb-2">
                @csrf
                @if ($report->exists) @method('PUT') @endif
                @php $inputClass = 'mt-1 h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 py-2 text-sm text-gray-900 outline-none focus:border-brand-500 dark:border-gray-700 dark:text-white/90'; @endphp
                <div class="grid gap-5 md:grid-cols-2">
                    <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Tanggal dan waktu kejadian *<input type="datetime-local" name="incident_at" required value="{{ old('incident_at', $report->incident_at?->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\TH:i')) }}" class="{{ $inputClass }}" /></label>
                    <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Judul insiden *<input name="title" required value="{{ old('title', $report->title) }}" class="{{ $inputClass }}" placeholder="Ringkasan singkat insiden" /></label>
                    <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Kategori *<select name="incident_category_id" required class="{{ $inputClass }} dark:bg-gray-900"><option value="">— pilih kategori —</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected((string) old('incident_category_id', $report->incident_category_id) === (string) $category->id)>{{ $category->name }}</option>@endforeach</select></label>
                    <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Lokasi<input name="location" value="{{ old('location', $report->location) }}" class="{{ $inputClass }}" placeholder="Lokasi insiden" /></label>
                    <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Nama pelapor *<input name="reporter_name" required value="{{ old('reporter_name', $report->reporter_name ?? auth()->user()->name) }}" class="{{ $inputClass }}" /></label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Prioritas *<select name="priority" required class="{{ $inputClass }} dark:bg-gray-900">@foreach (['rendah','sedang','tinggi','kritis'] as $value)<option value="{{ $value }}" @selected(old('priority', $report->priority ?? 'sedang') === $value)>{{ ucfirst($value) }}</option>@endforeach</select></label>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Status *<select name="status" required class="{{ $inputClass }} dark:bg-gray-900">@foreach (['dilaporkan','ditangani','selesai','ditutup'] as $value)<option value="{{ $value }}" @selected(old('status', $report->status ?? 'dilaporkan') === $value)>{{ ucfirst($value) }}</option>@endforeach</select></label>
                    </div>
                    <div class="grid grid-cols-3 gap-3" x-data="{ downtime: @js((string) old('has_downtime', $report->has_downtime ? '1' : '0')) }"><label class="text-sm font-medium text-gray-700 dark:text-gray-300">Downtime *<select name="has_downtime" x-model="downtime" required class="{{ $inputClass }} dark:bg-gray-900"><option value="0">Tidak</option><option value="1">Ya</option></select></label><label class="text-sm font-medium text-gray-700 dark:text-gray-300">Lama downtime<input type="number" name="downtime_duration" min="1" max="525600" :required="downtime === '1'" :disabled="downtime !== '1'" value="{{ old('downtime_duration', $report->downtime_duration) }}" class="{{ $inputClass }} disabled:opacity-50"></label><label class="text-sm font-medium text-gray-700 dark:text-gray-300">Satuan<select name="downtime_unit" :required="downtime === '1'" :disabled="downtime !== '1'" class="{{ $inputClass }} disabled:opacity-50 dark:bg-gray-900">@foreach(['menit'=>'Menit','jam'=>'Jam','hari'=>'Hari'] as $value=>$label)<option value="{{ $value }}" @selected(old('downtime_unit', $report->downtime_unit ?: 'menit') === $value)>{{ $label }}</option>@endforeach</select></label></div>
                    <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Lampiran bukti<input type="file" name="evidence" accept="image/jpeg,image/png,image/webp,application/pdf" class="{{ $inputClass }} py-2">@if($report->evidence_path)<a href="{{ route('admin.incident-reports.evidence', $report) }}" class="mt-1 block text-xs text-sky-600 hover:underline">Lampiran saat ini: {{ $report->evidence_original_name }}</a>@endif</label>
                    <label class="text-sm font-medium text-gray-700 dark:text-gray-300 md:col-span-2">Kronologi insiden *<textarea name="chronology" required rows="5" class="mt-1.5 w-full rounded-lg border border-gray-300 bg-transparent px-3 py-2 text-sm text-gray-900 outline-none focus:border-brand-500 dark:border-gray-700 dark:text-white" placeholder="Jelaskan urutan kejadian secara lengkap...">{{ old('chronology', $report->chronology) }}</textarea></label>
                    <label class="text-sm font-medium text-gray-700 dark:text-gray-300 md:col-span-2">Tindakan penanganan<textarea name="handling" rows="4" class="mt-1.5 w-full rounded-lg border border-gray-300 bg-transparent px-3 py-2 text-sm text-gray-900 outline-none focus:border-brand-500 dark:border-gray-700 dark:text-white" placeholder="Tuliskan tindakan yang sudah atau akan dilakukan...">{{ old('handling', $report->handling) }}</textarea></label>
                </div>
                <div class="flex justify-end gap-3 border-t border-gray-200 pt-5 dark:border-gray-800"><a href="{{ route('admin.incident-reports.index') }}" class="inline-flex h-10 items-center rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 dark:border-gray-700 dark:text-gray-300">Batal</a><button class="inline-flex h-10 items-center rounded-lg bg-sky-600 px-5 text-sm font-semibold text-white shadow-md shadow-sky-900/25 ring-2 ring-sky-500/80 hover:bg-sky-700 dark:bg-sky-500 dark:ring-sky-400/70 dark:hover:bg-sky-400">{{ $report->exists ? 'Simpan Perubahan' : 'Simpan Laporan' }}</button></div>
            </form>
            </div>
            </div>
        </x-dashboard.accent-card>
    </div>
@endsection
