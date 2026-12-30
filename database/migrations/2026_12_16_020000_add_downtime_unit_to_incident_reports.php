<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('incident_reports', function (Blueprint $table) {
            $table->renameColumn('downtime_minutes', 'downtime_duration');
        });
        Schema::table('incident_reports', function (Blueprint $table) {
            $table->string('downtime_unit', 10)->nullable()->after('downtime_duration');
        });
    }

    public function down(): void
    {
        Schema::table('incident_reports', function (Blueprint $table) {
            $table->dropColumn('downtime_unit');
            $table->renameColumn('downtime_duration', 'downtime_minutes');
        });
    }
};
