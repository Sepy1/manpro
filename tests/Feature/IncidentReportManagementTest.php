<?php

use App\Models\IncidentReport;
use App\Models\IncidentCategory;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('allows an admin to view and create incident reports', function () {
    $admin = User::factory()->admin()->create();
    $category = IncidentCategory::query()->create(['name' => 'Jaringan', 'is_active' => true]);
    Storage::fake('local');

    $this->actingAs($admin)
        ->get(route('admin.incident-reports.index'))
        ->assertOk()
        ->assertSee('Daftar Laporan Insiden')
        ->assertSee('Tambah Insiden')
        ->assertSee('incident-create-form');

    $this->actingAs($admin)
        ->get(route('admin.incident-reports.create'))
        ->assertRedirect(route('admin.incident-reports.index', ['open_create' => 1]));

    $this->actingAs($admin)
        ->post(route('admin.incident-reports.store'), [
            'incident_at' => '2026-12-16 09:30:00',
            'title' => 'Gangguan koneksi kantor pusat',
            'incident_category_id' => $category->id,
            'location' => 'Kantor Pusat',
            'reporter_name' => 'Petugas NOC',
            'priority' => 'tinggi',
            'status' => 'dilaporkan',
            'has_downtime' => '1',
            'downtime_duration' => 2,
            'downtime_unit' => 'jam',
            'chronology' => 'Koneksi terputus sejak pukul 09.30.',
            'evidence' => UploadedFile::fake()->image('bukti-insiden.jpg'),
        ])
        ->assertRedirect(route('admin.incident-reports.index'));

    $report = IncidentReport::query()->where('title', 'Gangguan koneksi kantor pusat')->first();
    expect($report)->not->toBeNull()
        ->and($report->report_number)->toBe('IRF-Jateng-20261216-001')
        ->and($report->has_downtime)->toBeTrue()
        ->and($report->downtime_duration)->toBe(2)
        ->and($report->downtime_unit)->toBe('jam');
    Storage::disk('local')->assertExists($report->evidence_path);

    $this->actingAs($admin)->post(route('admin.incident-reports.store'), [
        'incident_at' => '2026-12-16 10:00:00',
        'title' => 'Gangguan kedua',
        'incident_category_id' => $category->id,
        'reporter_name' => 'Petugas NOC',
        'priority' => 'sedang',
        'status' => 'dilaporkan',
        'has_downtime' => '0',
        'chronology' => 'Gangguan berikutnya pada hari yang sama.',
    ])->assertRedirect(route('admin.incident-reports.index'));

    expect(IncidentReport::query()->where('title', 'Gangguan kedua')->value('report_number'))
        ->toBe('IRF-Jateng-20261216-002');
});

it('allows an admin to manage incident categories', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->post(route('admin.incident-categories.store'), [
        'name' => 'Keamanan Informasi', 'is_active' => '1',
    ])->assertRedirect();

    $this->actingAs($admin)->get(route('admin.incident-categories.index'))
        ->assertOk()->assertSee('Keamanan Informasi');
});

it('keeps incident management restricted to admins', function () {
    $this->actingAs(User::factory()->create(['role' => 'officer']))
        ->get(route('admin.incident-reports.index'))
        ->assertForbidden();
});
