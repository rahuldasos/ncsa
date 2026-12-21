<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::table('enrollments',function(Blueprint $t){$t->text('notes')->nullable();$t->string('blocked_from_status')->nullable();});
        Schema::table('payments',function(Blueprint $t){
            $t->string('method')->default('online');$t->string('reference')->nullable();$t->string('payer_name')->nullable();$t->text('notes')->nullable();
            $t->boolean('is_manual')->default(false);$t->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
        });
        Schema::create('enrollment_revisions',function(Blueprint $t){
            $t->id();$t->foreignId('enrollment_id')->constrained();$t->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->text('reason');$t->json('previous_details');$t->timestamps();
        });
    }
    public function down()
    {
        Schema::dropIfExists('enrollment_revisions');
        Schema::table('payments',function(Blueprint $t){$t->dropForeign(['recorded_by']);$t->dropColumn(['method','reference','payer_name','notes','is_manual','recorded_by']);});
        Schema::table('enrollments',function(Blueprint $t){$t->dropColumn(['notes','blocked_from_status']);});
    }
};
