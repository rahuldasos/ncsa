<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hardcopy_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('course_id')->constrained();
            $table->unique(['enrollment_id', 'user_id', 'course_id'], 'hardcopy_requests_enrollment_identity_unique');
            $table->string('registration_number');
            $table->string('student_name');
            $table->string('course_name');
            $table->text('delivery_address');
            $table->json('document_types');
            $table->json('dispatched_document_ids')->nullable();
            $table->string('status')->default('requested');
            $table->string('courier', 120)->nullable();
            $table->string('tracking_number', 120)->nullable();
            $table->text('dispatch_notes')->nullable();
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hardcopy_requests');
    }
};
