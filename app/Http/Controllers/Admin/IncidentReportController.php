<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IncidentReport;
use App\Models\IncidentCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

class IncidentReportController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeAdmin();

        $reports = IncidentReport::query()
            ->with(['creator:id,name', 'incidentCategory:id,name'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->trim()->toString();
                $query->where(function ($query) use ($search) {
                    $query->where('report_number', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhere('reporter_name', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->latest('incident_at')
            ->paginate(15)
            ->withQueryString();

        $categories = IncidentCategory::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return view('pages.dashboard.incident-reports.index', compact('reports', 'categories'));
    }

    public function create(): RedirectResponse
    {
        $this->authorizeAdmin();

        return redirect()->route('admin.incident-reports.index', ['open_create' => 1]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeAdmin();
        $data = $this->validated($request);
        $this->fillCategoryName($data);
        $this->storeEvidence($request, $data);
        $data['created_by'] = $request->user()->id;
        $this->createWithAutomaticNumber($data);

        return redirect()->route('admin.incident-reports.index')->with('status', 'Laporan insiden berhasil ditambahkan.');
    }

    public function edit(IncidentReport $incidentReport): View
    {
        $this->authorizeAdmin();

        return view('pages.dashboard.incident-reports.form', [
            'report' => $incidentReport,
            'categories' => IncidentCategory::query()->where('is_active', true)->orWhereKey($incidentReport->incident_category_id)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, IncidentReport $incidentReport): RedirectResponse
    {
        $this->authorizeAdmin();
        $data = $this->validated($request, $incidentReport);
        $this->fillCategoryName($data);
        if ($request->hasFile('evidence')) {
            Storage::disk('local')->delete($incidentReport->evidence_path);
            $this->storeEvidence($request, $data);
        }
        $incidentReport->update($data);

        return redirect()->route('admin.incident-reports.index')->with('status', 'Laporan insiden berhasil diperbarui.');
    }

    public function destroy(IncidentReport $incidentReport): RedirectResponse
    {
        $this->authorizeAdmin();
        Storage::disk('local')->delete($incidentReport->evidence_path);
        $incidentReport->delete();

        return redirect()->route('admin.incident-reports.index')->with('status', 'Laporan insiden berhasil dihapus.');
    }

    public function evidence(IncidentReport $incidentReport): StreamedResponse
    {
        $this->authorizeAdmin();
        abort_unless($incidentReport->evidence_path && Storage::disk('local')->exists($incidentReport->evidence_path), 404);

        return Storage::disk('local')->download($incidentReport->evidence_path, $incidentReport->evidence_original_name);
    }

    private function validated(Request $request, ?IncidentReport $report = null): array
    {
        return $request->validate([
            'incident_at' => ['required', 'date'],
            'title' => ['required', 'string', 'max:255'],
            'incident_category_id' => ['required', 'integer', 'exists:incident_categories,id'],
            'location' => ['nullable', 'string', 'max:255'],
            'reporter_name' => ['required', 'string', 'max:150'],
            'priority' => ['required', 'in:rendah,sedang,tinggi,kritis'],
            'status' => ['required', 'in:dilaporkan,ditangani,selesai,ditutup'],
            'has_downtime' => ['required', 'boolean'],
            'downtime_duration' => ['nullable', 'required_if:has_downtime,1', 'integer', 'min:1', 'max:525600'],
            'downtime_unit' => ['nullable', 'required_if:has_downtime,1', 'in:menit,jam,hari'],
            'chronology' => ['required', 'string', 'max:10000'],
            'handling' => ['nullable', 'string', 'max:10000'],
            'evidence' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
        ]);
    }

    private function fillCategoryName(array &$data): void
    {
        $data['category'] = IncidentCategory::query()->findOrFail($data['incident_category_id'])->name;
        $data['has_downtime'] = (bool) $data['has_downtime'];
        if (! $data['has_downtime']) {
            $data['downtime_duration'] = null;
            $data['downtime_unit'] = null;
        }
        unset($data['evidence']);
    }

    private function storeEvidence(Request $request, array &$data): void
    {
        $file = $request->file('evidence');
        if (! $file) {
            unset($data['evidence']);
            return;
        }
        $data['evidence_path'] = $file->store('incident-evidence', 'local');
        $data['evidence_original_name'] = $file->getClientOriginalName();
        $data['evidence_mime_type'] = $file->getMimeType();
        unset($data['evidence']);
    }

    private function createWithAutomaticNumber(array $data): IncidentReport
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $data['report_number'] = $this->generateReportNumber($data['incident_at']);

            try {
                return IncidentReport::query()->create($data);
            } catch (QueryException $exception) {
                if ((string) $exception->getCode() !== '23000' || $attempt === 4) {
                    throw $exception;
                }
            }
        }

        abort(500, 'Nomor laporan insiden tidak dapat dibuat.');
    }

    private function generateReportNumber(string $incidentAt): string
    {
        $date = Carbon::parse($incidentAt)->format('Ymd');
        $prefix = "IRF-Jateng-{$date}-";
        $lastNumber = IncidentReport::query()
            ->where('report_number', 'like', $prefix.'%')
            ->orderByDesc('report_number')
            ->value('report_number');
        $sequence = $lastNumber ? ((int) substr($lastNumber, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->role === 'admin', 403);
    }
}
