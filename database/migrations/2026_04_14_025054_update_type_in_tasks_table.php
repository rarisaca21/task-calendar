<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('tasks')
            ->whereNull('type')
            ->update(['type' => 'task']);

        Schema::table('tasks', function (Blueprint $table) {
            $table->string('type')->default('task')->change();
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->string('type')->nullable()->change();
        });
    }
};
