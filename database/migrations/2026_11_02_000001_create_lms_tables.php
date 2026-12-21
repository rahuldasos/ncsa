<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration { public function up(){
Schema::table('users',function(Blueprint $t){$t->string('mobile',24)->nullable()->unique();$t->boolean('is_student')->default(true);$t->boolean('is_active')->default(true);$t->boolean('must_change_password')->default(false);$t->json('profile')->nullable();});
Schema::create('roles',function(Blueprint $t){$t->id();$t->string('name');$t->string('slug')->unique();$t->json('permissions');$t->timestamps();});
Schema::create('categories',function(Blueprint $t){$t->id();$t->string('name');$t->string('slug')->unique();$t->text('description')->nullable();$t->string('image')->nullable();$t->json('seo')->nullable();$t->boolean('is_published')->default(true);$t->integer('sort_order')->default(0);$t->timestamps();});
Schema::create('courses',function(Blueprint $t){$t->id();$t->foreignId('category_id')->constrained('categories');$t->string('name');$t->string('slug')->unique();$t->string('code')->unique();$t->unsignedBigInteger('source_id')->nullable()->unique();$t->string('image')->nullable();$t->longText('content')->nullable();$t->text('eligibility')->nullable();$t->string('duration')->nullable();$t->decimal('price_inr',12,2)->nullable();$t->decimal('price_usd',12,2)->nullable();$t->boolean('is_published')->default(false);$t->boolean('enrollment_enabled')->default(false);$t->boolean('is_demo')->default(false);$t->boolean('featured')->default(false);$t->decimal('pass_percentage',5,2)->default(40);$t->unsignedInteger('revision')->default(1);$t->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();$t->json('seo')->nullable();$t->timestamps();});
Schema::create('subjects',function(Blueprint $t){$t->id();$t->foreignId('course_id')->constrained()->cascadeOnDelete();$t->string('title');$t->string('slug');$t->string('image')->nullable();$t->longText('content')->nullable();$t->string('pdf_path')->nullable();$t->integer('sort_order')->default(0);$t->boolean('is_published')->default(false);$t->unique(['course_id','slug']);$t->timestamps();});
Schema::create('questions',function(Blueprint $t){$t->id();$t->foreignId('subject_id')->constrained()->cascadeOnDelete();$t->text('text');$t->json('options');$t->unsignedTinyInteger('correct_option');$t->decimal('marks',8,2)->default(1);$t->integer('sort_order')->default(0);$t->timestamps();});
Schema::create('enrollments',function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained();$t->foreignId('course_id')->constrained();$t->string('registration_number')->unique();$t->string('status')->default('pending')->index();$t->decimal('amount',12,2);$t->string('currency',3);$t->string('country',2);$t->json('course_snapshot');$t->timestamp('started_at')->nullable();$t->timestamp('completed_at')->nullable();$t->unique(['user_id','course_id']);$t->timestamps();});
Schema::create('payments',function(Blueprint $t){$t->id();$t->foreignId('enrollment_id')->constrained();$t->foreignId('user_id')->constrained();$t->string('order_id')->nullable()->unique();$t->string('payment_id')->nullable()->unique();$t->string('currency',3);$t->decimal('amount',12,2);$t->string('status')->default('created');$t->string('mode')->default('test');$t->json('metadata')->nullable();$t->timestamp('paid_at')->nullable();$t->timestamps();});
Schema::create('payment_events',function(Blueprint $t){$t->id();$t->string('event_id')->unique();$t->string('type');$t->json('payload');$t->timestamp('processed_at')->nullable();$t->timestamps();});
Schema::create('exam_attempts',function(Blueprint $t){$t->id();$t->foreignId('enrollment_id')->constrained();$t->foreignId('subject_id')->constrained();$t->string('run_token',64)->nullable();$t->string('status')->default('in_progress');$t->json('question_snapshot');$t->json('answers')->nullable();$t->decimal('obtained_marks',10,2)->default(0);$t->decimal('total_marks',10,2)->default(0);$t->timestamp('submitted_at')->nullable();$t->unique(['enrollment_id','subject_id']);$t->timestamps();});
Schema::create('mark_adjustments',function(Blueprint $t){$t->id();$t->foreignId('exam_attempt_id')->constrained();$t->foreignId('user_id')->constrained();$t->decimal('previous_marks',10,2);$t->decimal('new_marks',10,2);$t->text('reason');$t->timestamps();});
Schema::create('documents',function(Blueprint $t){$t->id();$t->foreignId('enrollment_id')->constrained();$t->string('type');$t->string('serial')->unique();$t->unsignedInteger('revision')->default(1);$t->string('status')->default('current');$t->string('path')->nullable();$t->json('snapshot');$t->timestamp('issued_at')->nullable();$t->unique(['enrollment_id','type','revision']);$t->timestamps();});
Schema::create('content_entries',function(Blueprint $t){$t->id();$t->string('type')->index();$t->string('title');$t->string('slug');$t->text('excerpt')->nullable();$t->longText('content')->nullable();$t->string('image')->nullable();$t->string('file_path')->nullable();$t->string('status')->default('draft');$t->integer('sort_order')->default(0);$t->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();$t->json('seo')->nullable();$t->json('data')->nullable();$t->unique(['type','slug']);$t->timestamps();});
Schema::create('settings',function(Blueprint $t){$t->id();$t->string('key')->unique();$t->longText('value')->nullable();$t->boolean('secret')->default(false);$t->timestamps();});
Schema::create('audit_logs',function(Blueprint $t){$t->id();$t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();$t->string('action');$t->string('subject_type')->nullable();$t->unsignedBigInteger('subject_id')->nullable();$t->json('before')->nullable();$t->json('after')->nullable();$t->string('ip',45)->nullable();$t->timestamps();});
Schema::create('mail_deliveries',function(Blueprint $t){$t->id();$t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();$t->string('to');$t->string('subject');$t->string('template');$t->longText('payload');$t->string('status')->default('queued');$t->unsignedInteger('attempts')->default(0);$t->text('last_error')->nullable();$t->timestamp('sent_at')->nullable();$t->timestamps();});
Schema::create('enquiries',function(Blueprint $t){$t->id();$t->string('name');$t->string('email');$t->string('mobile')->nullable();$t->text('message');$t->string('status')->default('new');$t->timestamps();});
Schema::create('role_user',function(Blueprint $t){$t->foreignId('role_id')->constrained()->cascadeOnDelete();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->primary(['role_id','user_id']);});
Schema::create('category_course',function(Blueprint $t){$t->foreignId('category_id')->constrained()->cascadeOnDelete();$t->foreignId('course_id')->constrained()->cascadeOnDelete();$t->primary(['category_id','course_id']);});
Schema::create('jobs',function(Blueprint $t){$t->bigIncrements('id');$t->string('queue')->index();$t->longText('payload');$t->unsignedTinyInteger('attempts');$t->unsignedInteger('reserved_at')->nullable();$t->unsignedInteger('available_at');$t->unsignedInteger('created_at');});
}
public function down(){Schema::disableForeignKeyConstraints();foreach(array (
  0 => 'jobs',
  1 => 'role_user',
  2 => 'category_course',
  3 => 'enquiries',
  4 => 'mail_deliveries',
  5 => 'audit_logs',
  6 => 'settings',
  7 => 'content_entries',
  8 => 'documents',
  9 => 'mark_adjustments',
  10 => 'exam_attempts',
  11 => 'payment_events',
  12 => 'payments',
  13 => 'enrollments',
  14 => 'questions',
  15 => 'subjects',
  16 => 'courses',
  17 => 'categories',
  18 => 'roles',
) as $table)Schema::dropIfExists($table);Schema::enableForeignKeyConstraints();Schema::table('users',function(Blueprint $t){$t->dropColumn(['mobile','is_student','is_active','must_change_password','profile']);});}};
