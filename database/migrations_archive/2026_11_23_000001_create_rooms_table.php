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
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('building');
            $table->enum('category', ['classroom', 'auditorium', 'meeting_room', 'other']);
            $table->integer('capacity');
            $table->string('dimensions');
            $table->string('layout_image')->nullable();
            $table->string('photo')->nullable();
            $table->text('description')->nullable();
            $table->text('room_rules')->nullable();
            $table->text('fixed_assets')->nullable();
            $table->string('operating_hours');
            $table->integer('lead_time_days')->default(3);
            $table->string('qr_token', 64)->unique()->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
