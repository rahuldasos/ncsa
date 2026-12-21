<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('content_entries', 'content_mode')) {
            Schema::table('content_entries', function (Blueprint $table) {
                $table->string('content_mode', 10)->default('visual');
            });
        }
    }

    public function down(): void
    {
        Schema::table('content_entries', function (Blueprint $table) {
            $table->dropColumn('content_mode');
        });
    }
};
