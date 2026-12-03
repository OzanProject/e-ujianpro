<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institutions', function (Blueprint $table) {
            if (!Schema::hasColumn('institutions', 'student_motivation')) {
                $table->text('student_motivation')->nullable()->after('academic_year');
            }
            if (!Schema::hasColumn('institutions', 'student_motivation_author')) {
                $table->string('student_motivation_author', 120)->nullable()->after('student_motivation');
            }
            if (!Schema::hasColumn('institutions', 'show_student_motivation')) {
                $table->boolean('show_student_motivation')->default(true)->after('student_motivation_author');
            }
        });
    }

    public function down(): void
    {
        Schema::table('institutions', function (Blueprint $table) {
            $columns = array_filter(
                ['student_motivation', 'student_motivation_author', 'show_student_motivation'],
                fn (string $col) => Schema::hasColumn('institutions', $col)
            );

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
