<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IncidentCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IncidentCategoryController extends Controller
{
    public function index(): View
    {
        $this->authorizeAdmin();
        return view('pages.dashboard.incident-categories.index', [
            'categories' => IncidentCategory::query()->withCount('reports')->orderBy('name')->paginate(15),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeAdmin();
        IncidentCategory::query()->create($this->validated($request));
        return back()->with('status', 'Kategori insiden berhasil ditambahkan.');
    }

    public function update(Request $request, IncidentCategory $incidentCategory): RedirectResponse
    {
        $this->authorizeAdmin();
        $incidentCategory->update($this->validated($request, $incidentCategory));
        return back()->with('status', 'Kategori insiden berhasil diperbarui.');
    }

    public function destroy(IncidentCategory $incidentCategory): RedirectResponse
    {
        $this->authorizeAdmin();
        abort_if($incidentCategory->reports()->exists(), 422, 'Kategori masih digunakan pada laporan insiden.');
        $incidentCategory->delete();
        return back()->with('status', 'Kategori insiden berhasil dihapus.');
    }

    private function validated(Request $request, ?IncidentCategory $category = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:incident_categories,name'.($category ? ','.$category->id : '')],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        return $data;
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->role === 'admin', 403);
    }
}
