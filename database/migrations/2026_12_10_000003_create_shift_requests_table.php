<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shift_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('shift_schedule_id')->nullable()->constrained('shift_schedules')->nullOnDelete();
            $table->foreignId('from_shift_id')->constrained('shifts')->restrictOnDelete();
            $table->foreignId('to_shift_id')->constrained('shifts')->restrictOnDelete();
            $table->date('request_date');
            $table->text('reason');
            $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled'])->default('pending');
            $table->text('admin_note')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'request_date']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shift_requests');
    }
};
