<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promotions', function (Blueprint $table) {
            $table->timestamp('undone_at')->nullable()->after('processed_at');
        });

        Schema::table('promotion_items', function (Blueprint $table) {
            $table->string('previous_status')->nullable()->after('status')
                ->comment('status student_sections sumber sebelum diproses, dipakai saat undo');
            $table->unsignedBigInteger('created_student_section_id')->nullable()->after('source_student_section_id')
                ->comment('student_sections baru hasil kenaikan, dihapus saat undo');

            $table->index('promotion_id');
        });
    }

    public function down(): void
    {
        Schema::table('promotion_items', function (Blueprint $table) {
            $table->dropIndex(['promotion_id']);
            $table->dropColumn(['previous_status', 'created_student_section_id']);
        });

        Schema::table('promotions', function (Blueprint $table) {
            $table->dropColumn('undone_at');
        });
    }
};