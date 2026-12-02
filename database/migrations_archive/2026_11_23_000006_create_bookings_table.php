<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference_no', 30)->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('room_id')->constrained('rooms')->restrictOnDelete();
            $table->enum('requester_type', ['student', 'organization', 'lecturer', 'staff']);
            $table->string('event_name');
            $table->enum('event_type', ['training', 'seminar', 'worship', 'meeting', 'other']);
            $table->json('activities')->nullable();
            $table->text('description');
            $table->integer('participant_count');
            $table->date('event_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('room_setup');
            $table->text('setup_note')->nullable();
            $table->boolean('has_vendor')->default(false);
            $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled', 'released'])->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->dateTime('submitted_at');
            $table->dateTime('decided_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->dateTime('reminder_sent_at')->nullable();
            $table->dateTime('flagged_at')->nullable();
            $table->enum('verification_result', ['in_use', 'empty'])->nullable();
            $table->dateTime('check_in_at')->nullable();
            $table->boolean('setup_agreed')->default(false);
            $table->timestamps();

            $table->index(['room_id', 'event_date', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
