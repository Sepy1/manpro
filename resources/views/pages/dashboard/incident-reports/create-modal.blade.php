<div x-show="showCreateModal" x-cloak
    class="fixed inset-0 z-[100001] flex items-center justify-center bg-slate-950/70 p-3 backdrop-blur-sm sm:p-5"
    role="dialog" aria-modal="true" aria-labelledby="incident-create-title"
    @click.self="showCreateModal = false">
    <div x-show="showCreateModal"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="translate-y-3 scale-95 opacity-0"
        x-transition:enter-end="translate-y-0 scale-100 opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="translate-y-0 scale-100 opacity-100"
        x-transition:leave-end="translate-y-3 scale-95 opacity-0"
        class="flex max-h-[92vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-900">

        <div class="flex shrink-0 items-start justify-between gap-4 border-b border-gray-200 px-5 py-4 dark:border-gray-800 lg:px-6">
            <div>
                <h2 id="incident-create-title" class="text-lg font-semibold text-gray-900 dark:text-white">Form Laporan Insiden</h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Nomor dibuat otomatis saat disimpan: <span class="font-mono">IRF-Jateng-YYYYMMDD-001</span>.</p>
            </div>
            <button type="button" @click="showCreateModal = false" class="rounded-lg p-2 text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-white/10" aria-label="Tutup modal">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-width="2" d="M6 6l12 12M18 6 6 18" /></svg>
            </button>
        </div>

        <form id="incident-create-form" method="POST" enctype="multipart/form-data" action="{{ route('admin.incident-reports.store') }}" class="flex min-h-0 flex-1 flex-col">
            @csrf
            <div class="min-h-0 flex-1 overflow-y-auto px-5 py-5 lg:px-6">
                @if ($errors->any())
                    <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900/50 dark:bg-red-950/30 dark:text-red-200">
                        <p class="font-semibold">Data belum dapat disimpan:</p>
                        <ul class="mt-1 list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif

                @php $modalInput = 'mt-1 h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 py-2 text-sm text-gray-900 outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:text-white/90'; @endphp
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Tanggal dan waktu kejadian <span class="text-red-500">*</span>
                        <input type="datetime-local" name="incident_at" required value="{{ old('incident_at', now()->format('Y-m-d\TH:i')) }}" class="{{ $modalInput }}" />
                    </label>
                    <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Judul insiden <span class="text-red-500">*</span>
                        <input name="title" required maxlength="255" value="{{ old('title') }}" class="{{ $modalInput }}" placeholder="Ringkasan singkat insiden" />
                    </label>
                    <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Kategori <span class="text-red-500">*</span>
                        <select name="incident_category_id" required class="{{ $modalInput }} dark:bg-slate-900"><option value="">— pilih kategori —</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected((string) old('incident_category_id') === (string) $category->id)>{{ $category->name }}</option>@endforeach</select>
                    </label>
                    <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Lokasi
                        <input name="location" maxlength="255" value="{{ old('location') }}" class="{{ $modalInput }}" placeholder="Lokasi insiden" />
                    </label>
                    <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Nama pelapor <span class="text-red-500">*</span>
                        <input name="reporter_name" required maxlength="150" value="{{ old('reporter_name', auth()->user()->name) }}" class="{{ $modalInput }}" />
                    </label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Prioritas <span class="text-red-500">*</span>
                            <select name="priority" required class="{{ $modalInput }} dark:bg-slate-900">@foreach (['rendah','sedang','tinggi','kritis'] as $value)<option value="{{ $value }}" @selected(old('priority', 'sedang') === $value)>{{ ucfirst($value) }}</option>@endforeach</select>
                        </label>
                        <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Status <span class="text-red-500">*</span>
                            <select name="status" required class="{{ $modalInput }} dark:bg-slate-900">@foreach (['dilaporkan','ditangani','selesai','ditutup'] as $value)<option value="{{ $value }}" @selected(old('status', 'dilaporkan') === $value)>{{ ucfirst($value) }}</option>@endforeach</select>
                        </label>
                    </div>
                    <div class="grid grid-cols-3 gap-3" x-data="{ downtime: @js((string) old('has_downtime', '0')) }">
                        <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Downtime <span class="text-red-500">*</span><select name="has_downtime" x-model="downtime" required class="{{ $modalInput }} dark:bg-slate-900"><option value="0">Tidak</option><option value="1">Ya</option></select></label>
                        <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Lama downtime<input type="number" name="downtime_duration" min="1" max="525600" :required="downtime === '1'" :disabled="downtime !== '1'" value="{{ old('downtime_duration') }}" class="{{ $modalInput }} disabled:cursor-not-allowed disabled:opacity-50" placeholder="Contoh: 2"></label>
                        <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Satuan<select name="downtime_unit" :required="downtime === '1'" :disabled="downtime !== '1'" class="{{ $modalInput }} disabled:cursor-not-allowed disabled:opacity-50 dark:bg-slate-900"><option value="menit" @selected(old('downtime_unit', 'menit') === 'menit')>Menit</option><option value="jam" @selected(old('downtime_unit') === 'jam')>Jam</option><option value="hari" @selected(old('downtime_unit') === 'hari')>Hari</option></select></label>
                    </div>
                    <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Lampiran bukti insiden<input type="file" name="evidence" accept="image/jpeg,image/png,image/webp,application/pdf" class="mt-1 block h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 py-2 text-sm file:mr-3 file:border-0 file:bg-transparent file:text-xs dark:border-gray-700 dark:text-white/90"><span class="mt-1 block text-[11px] font-normal text-gray-400">JPG, PNG, WEBP, atau PDF. Maksimal 10 MB.</span></label>
                    <label class="text-xs font-medium text-gray-600 dark:text-gray-300 md:col-span-2">Kronologi insiden <span class="text-red-500">*</span>
                        <textarea name="chronology" required rows="4" maxlength="10000" class="mt-1 w-full rounded-lg border border-gray-300 bg-transparent px-3 py-2 text-sm text-gray-900 outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:text-white/90" placeholder="Jelaskan urutan kejadian secara lengkap...">{{ old('chronology') }}</textarea>
                    </label>
                    <label class="text-xs font-medium text-gray-600 dark:text-gray-300 md:col-span-2">Tindakan penanganan
                        <textarea name="handling" rows="3" maxlength="10000" class="mt-1 w-full rounded-lg border border-gray-300 bg-transparent px-3 py-2 text-sm text-gray-900 outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:text-white/90" placeholder="Tuliskan tindakan yang sudah atau akan dilakukan...">{{ old('handling') }}</textarea>
                    </label>
                </div>
            </div>

            <div class="flex shrink-0 justify-end gap-3 border-t border-gray-200 bg-gray-50 px-5 py-4 dark:border-gray-800 dark:bg-slate-900 lg:px-6">
                <button type="button" @click="showCreateModal = false" class="inline-flex h-10 items-center rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/10">Batal</button>
                <button type="submit" class="inline-flex h-10 items-center rounded-lg bg-sky-600 px-5 text-sm font-semibold text-white shadow-md shadow-sky-900/25 ring-2 ring-sky-500/80 hover:bg-sky-700 dark:bg-sky-500 dark:ring-sky-400/70 dark:hover:bg-sky-400">Simpan Laporan</button>
            </div>
        </form>
    </div>
</div>
