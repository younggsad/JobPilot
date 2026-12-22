<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->timestamp('blocked_at')->nullable()->index());
        Schema::table('companies', fn (Blueprint $table) => $table->timestamp('blocked_at')->nullable()->index());
    }

    public function down(): void
    {
        Schema::table('companies', fn (Blueprint $table) => $table->dropColumn('blocked_at'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('blocked_at'));
    }
};
