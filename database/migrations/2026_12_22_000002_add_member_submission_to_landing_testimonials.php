<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 22 Dec 2026 -- members can submit their own testimonial (photo, rating, review) from the
// dashboard. It waits as `pending` until an admin approves it; only approved + active rows show
// on the front page. Rows added by admin on the Front Page screen are approved from the start,
// so every existing row is backfilled as `approved`.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('landing_testimonials', function (Blueprint $table) {
            $table->uuid('user_id')->nullable()->after('id');
            $table->string('status', 20)->default('approved')->after('is_active'); // pending | approved | rejected
            $table->string('admin_note', 300)->nullable()->after('status');
            $table->uuid('reviewed_by')->nullable()->after('admin_note');
            $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');

            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->index(['status', 'is_active']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::table('landing_testimonials', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropIndex(['status', 'is_active']);
            $table->dropIndex(['user_id']);
            $table->dropColumn(['user_id', 'status', 'admin_note', 'reviewed_by', 'reviewed_at']);
        });
    }
};
