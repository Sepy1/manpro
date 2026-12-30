<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incident_reports', function (Blueprint $table) {
            $table->id();
            $table->string('report_number')->unique();
            $table->dateTime('incident_at');
            $table->string('title');
            $table->string('category');
            $table->string('location')->nullable();
            $table->string('reporter_name');
            $table->enum('priority', ['rendah', 'sedang', 'tinggi', 'kritis'])->default('sedang');
            $table->enum('status', ['dilaporkan', 'ditangani', 'selesai', 'ditutup'])->default('dilaporkan');
            $table->text('chronology');
            $table->text('handling')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'priority']);
            $table->index('incident_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incident_reports');
    }
};
