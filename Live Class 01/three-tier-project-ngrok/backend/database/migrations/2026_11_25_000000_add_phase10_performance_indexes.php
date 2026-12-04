<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_results', function (Blueprint $table) {
            $table->index(['user_id', 'finalized_at'], 'exam_results_user_finalized_idx');
            $table->index(['user_id', 'result_status'], 'exam_results_user_status_idx');
            $table->index(['exam_id', 'result_status'], 'exam_results_exam_status_idx');
        });

        Schema::table('result_details', function (Blueprint $table) {
            $table->index(['exam_result_id', 'is_correct', 'is_unanswered'], 'result_details_practice_pool_idx');
        });

        Schema::table('package_purchases', function (Blueprint $table) {
            $table->index(['user_id', 'status', 'ends_at'], 'package_purchases_access_idx');
        });

        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->index(['status', 'paid_at'], 'payment_transactions_revenue_idx');
        });

        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->index(['started_at'], 'exam_attempts_started_at_idx');
        });
    }

    public function down(): void
    {
        Schema::table('exam_results', function (Blueprint $table) {
            $table->dropIndex('exam_results_user_finalized_idx');
            $table->dropIndex('exam_results_user_status_idx');
            $table->dropIndex('exam_results_exam_status_idx');
        });

        Schema::table('result_details', function (Blueprint $table) {
            $table->dropIndex('result_details_practice_pool_idx');
        });

        Schema::table('package_purchases', function (Blueprint $table) {
            $table->dropIndex('package_purchases_access_idx');
        });

        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->dropIndex('payment_transactions_revenue_idx');
        });

        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->dropIndex('exam_attempts_started_at_idx');
        });
    }
};
