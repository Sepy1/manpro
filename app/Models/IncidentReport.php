<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IncidentReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'report_number', 'incident_at', 'title', 'category', 'incident_category_id', 'location',
        'reporter_name', 'priority', 'status', 'has_downtime', 'downtime_duration', 'downtime_unit', 'chronology', 'handling',
        'evidence_path', 'evidence_original_name', 'evidence_mime_type', 'created_by',
    ];

    protected function casts(): array
    {
        return ['incident_at' => 'datetime', 'has_downtime' => 'boolean'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function incidentCategory(): BelongsTo
    {
        return $this->belongsTo(IncidentCategory::class);
    }
}
