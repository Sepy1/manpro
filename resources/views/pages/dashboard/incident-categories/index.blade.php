@extends('layouts.admin')

@section('admin-content')
    <x-common.page-breadcrumb pageTitle="Parameter: Kategori Insiden" />
    <div class="flex min-h-0 flex-1 flex-col gap-4" x-data="{ showAddForm: @js($errors->any()) }">
        @if (session('status'))<div class="rounded-lg border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-800 dark:border-green-900/40 dark:bg-green-900/20 dark:text-green-200">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800 dark:border-red-900/40 dark:bg-red-900/20 dark:text-red-200">{{ $errors->first() }}</div>@endif

        <x-dashboard.accent-card accent-index="3" shell-overflow="visible" class="flex min-h-0 flex-1 flex-col" padding="p-5 lg:p-6">
            <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div><h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Daftar Kategori Insiden</h3><p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Kategori aktif tersedia pada dropdown form laporan insiden.</p></div>
                <button type="button" @click="showAddForm = !showAddForm" class="inline-flex h-10 shrink-0 items-center justify-center rounded-lg bg-sky-600 px-4 text-sm font-semibold text-white shadow-md shadow-sky-900/25 ring-2 ring-sky-500/80 hover:bg-sky-700 dark:bg-sky-500 dark:ring-sky-400/70 dark:hover:bg-sky-400"><span x-text="showAddForm ? 'Tutup Form' : 'Tambah Kategori'"></span></button>
            </div>

            <form x-show="showAddForm" x-cloak x-transition method="POST" action="{{ route('admin.incident-categories.store') }}" class="mb-4 grid grid-cols-1 gap-3 rounded-xl border border-gray-200 bg-gray-50/60 p-4 sm:grid-cols-[minmax(0,1fr)_auto_auto] dark:border-gray-700 dark:bg-white/[0.02]">
                @csrf
                <div><label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">Nama kategori</label><input type="text" name="name" value="{{ old('name') }}" required maxlength="100" placeholder="Contoh: Gangguan Jaringan" class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-transparent dark:text-white/90" /></div>
                <label class="flex h-10 items-center gap-2 self-end text-sm text-gray-700 dark:text-gray-300"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="rounded border-gray-300 dark:border-gray-600" /> Aktif</label>
                <button type="submit" class="inline-flex h-10 items-center self-end rounded-lg border border-brand-500 px-4 text-sm font-medium text-brand-600 hover:bg-brand-50 dark:border-brand-400 dark:text-white/90 dark:hover:bg-brand-500/10">Simpan</button>
            </form>

            <div class="min-h-0 flex-1 overflow-auto">
                <table class="w-full min-w-[720px] table-fixed border-separate border-spacing-0">
                    <thead class="[&_th]:sticky [&_th]:top-0 [&_th]:z-10 [&_th]:border-b [&_th]:border-gray-200 [&_th]:bg-white dark:[&_th]:border-gray-800 dark:[&_th]:bg-slate-900"><tr>
                        <th class="w-[10%] px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">ID</th><th class="w-[42%] px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Nama Kategori</th><th class="w-[15%] px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Status</th><th class="w-[13%] px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Digunakan</th><th class="w-[20%] px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Aksi</th>
                    </tr></thead>
                    <tbody>
                        @forelse ($categories as $category)
                            <tr x-data="{ edit: false }" class="border-b border-gray-100 dark:border-gray-800">
                                <td class="px-3 py-3 text-sm text-gray-700 dark:text-gray-300">{{ $category->id }}</td>
                                <td class="px-3 py-3 text-sm text-gray-700 dark:text-gray-300">
                                    <span x-show="!edit" class="font-medium text-gray-900 dark:text-white/90">{{ $category->name }}</span>
                                    <form x-show="edit" x-cloak id="category-edit-{{ $category->id }}" method="POST" action="{{ route('admin.incident-categories.update', $category) }}">@csrf @method('PUT')<input type="text" name="name" value="{{ $category->name }}" required maxlength="100" class="h-9 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:text-white/90" /></form>
                                </td>
                                <td class="px-3 py-3 text-sm"><span x-show="!edit" class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $category->is_active ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300' : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300' }}">{{ $category->is_active ? 'Aktif' : 'Nonaktif' }}</span><label x-show="edit" x-cloak class="inline-flex items-center gap-2 text-xs text-gray-600 dark:text-gray-300"><input type="checkbox" name="is_active" value="1" form="category-edit-{{ $category->id }}" @checked($category->is_active) class="rounded border-gray-300 dark:border-gray-600" /> Aktif</label></td>
                                <td class="px-3 py-3 text-sm text-gray-700 dark:text-gray-300">{{ $category->reports_count }} laporan</td>
                                <td class="px-3 py-3 text-sm"><div class="flex items-center gap-2">
                                    <button type="submit" form="category-edit-{{ $category->id }}" x-show="edit" x-cloak class="inline-flex h-9 items-center rounded-lg border border-brand-500 px-3 text-sm font-medium text-brand-600 dark:border-brand-400 dark:text-white/90">Simpan</button>
                                    <button type="button" @click="edit = !edit" class="inline-flex h-9 items-center rounded-lg border border-brand-500 px-3 text-sm font-medium text-brand-600 hover:bg-brand-50 dark:border-brand-400 dark:text-white/90 dark:hover:bg-brand-500/10"><span x-text="edit ? 'Batal' : 'Edit'"></span></button>
                                    <form method="POST" action="{{ route('admin.incident-categories.destroy', $category) }}" onsubmit="return confirm('Hapus kategori ini?')">@csrf @method('DELETE')<button type="submit" @disabled($category->reports_count > 0) title="{{ $category->reports_count > 0 ? 'Kategori masih digunakan' : 'Hapus kategori' }}" class="inline-flex h-9 items-center rounded-lg border border-red-400 px-3 text-sm font-medium text-red-600 hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-red-500 dark:text-red-300 dark:hover:bg-red-900/20">Hapus</button></form>
                                </div></td>
                            </tr>
                        @empty<tr><td colspan="5" class="px-3 py-10 text-center text-sm text-gray-500 dark:text-gray-400">Belum ada kategori insiden. Klik “Tambah Kategori” untuk membuat data pertama.</td></tr>@endforelse
                    </tbody>
                </table>
            </div>
            @if ($categories->hasPages())<div class="mt-4 border-t border-gray-200 pt-3 dark:border-gray-800">{{ $categories->links() }}</div>@endif
        </x-dashboard.accent-card>
    </div>
@endsection
