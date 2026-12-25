<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('time_entries', function (Blueprint $table) {
            $table->timestamp('paused_at')->nullable();
            $table->unsignedInteger('paused_seconds')->default(0);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->string('contact', 30)->nullable();
            $table->string('gender', 40)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('time_entries', fn (Blueprint $table) => $table->dropColumn(['paused_at', 'paused_seconds']));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['contact', 'gender']));
    }
};
