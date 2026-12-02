<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('exam_sessions', 'kkm')) {
            Schema::table('exam_sessions', function (Blueprint $table) {
                $table->integer('kkm')->nullable()->after('target_kelas');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('exam_sessions', 'kkm')) {
            Schema::table('exam_sessions', function (Blueprint $table) {
                $table->dropColumn('kkm');
            });
        }
    }
};
