<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('time_breaks', fn (Blueprint $table) => $table->boolean('is_switch')->default(false));
    }

    public function down(): void
    {
        Schema::table('time_breaks', fn (Blueprint $table) => $table->dropColumn('is_switch'));
    }
};
