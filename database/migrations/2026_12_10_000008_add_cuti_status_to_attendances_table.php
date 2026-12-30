<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->string('status', 30)->default('hadir')->change();
        });
    }

    public function down(): void
    {
        // Keep string column safely reversible without data loss for existing 'cuti' rows
    }
};
