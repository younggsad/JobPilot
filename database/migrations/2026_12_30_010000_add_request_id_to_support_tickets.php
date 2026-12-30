<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('support_tickets', function (Blueprint $table): void {
            $table->uuid('request_id')->nullable();
            $table->unique(['user_id', 'request_id']);
        });
    }

    public function down(): void
    {
        Schema::table('support_tickets', function (Blueprint $table): void {
            $table->dropUnique(['user_id', 'request_id']);
            $table->dropColumn('request_id');
        });
    }
};
