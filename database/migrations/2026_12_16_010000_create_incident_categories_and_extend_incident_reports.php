<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incident_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('incident_reports', function (Blueprint $table) {
            $table->foreignId('incident_category_id')->nullable()->after('category')->constrained('incident_categories')->nullOnDelete();
            $table->boolean('has_downtime')->default(false)->after('status');
            $table->unsignedInteger('downtime_minutes')->nullable()->after('has_downtime');
            $table->string('evidence_path')->nullable()->after('handling');
            $table->string('evidence_original_name')->nullable()->after('evidence_path');
            $table->string('evidence_mime_type', 100)->nullable()->after('evidence_original_name');
        });
    }

    public function down(): void
    {
        Schema::table('incident_reports', function (Blueprint $table) {
            $table->dropConstrainedForeignId('incident_category_id');
            $table->dropColumn(['has_downtime', 'downtime_minutes', 'evidence_path', 'evidence_original_name', 'evidence_mime_type']);
        });
        Schema::dropIfExists('incident_categories');
    }
};
