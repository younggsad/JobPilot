<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('city')->nullable();
            $table->string('contact_details')->nullable();
            $table->text('experience_summary')->nullable();
            $table->text('skills')->nullable();
            $table->longText('resume_text')->nullable();
            $table->string('resume_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['city', 'contact_details', 'experience_summary', 'skills', 'resume_text', 'resume_path']);
        });
    }
};
