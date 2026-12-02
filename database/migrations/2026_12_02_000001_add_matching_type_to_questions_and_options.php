<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE `questions`
                MODIFY COLUMN `type`
                ENUM('multiple_choice', 'multiple_choice_complex', 'boolean_grid', 'matching', 'essay')
                NOT NULL
                DEFAULT 'multiple_choice'
            ");
        }

        if (!Schema::hasColumn('question_options', 'match_content')) {
            Schema::table('question_options', function (Blueprint $table) {
                $table->text('match_content')->nullable()->after('content');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('question_options', 'match_content')) {
            Schema::table('question_options', function (Blueprint $table) {
                $table->dropColumn('match_content');
            });
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE `questions`
                MODIFY COLUMN `type`
                ENUM('multiple_choice', 'multiple_choice_complex', 'boolean_grid', 'essay')
                NOT NULL
                DEFAULT 'multiple_choice'
            ");
        }
    }
};
