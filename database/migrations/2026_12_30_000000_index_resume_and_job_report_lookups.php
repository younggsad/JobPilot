<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->index('resume_path'));
        Schema::table('job_reports', fn (Blueprint $table) => $table->index(['job_id', 'status']));
    }

    public function down(): void
    {
        Schema::table('job_reports', fn (Blueprint $table) => $table->dropIndex(['job_id', 'status']));
        Schema::table('users', fn (Blueprint $table) => $table->dropIndex(['resume_path']));
    }
};
