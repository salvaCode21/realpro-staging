<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// NULL = today's global catalog (DB1/DB2/DB3/VAL/PUR), unchanged. Non-null =
// a question admin has exceptionally added for one specific group after a
// member raised it as a must-have for that group's consensus (owner-agreed
// 14 Oct 2026). This is also what makes the n-1-of-N consensus trigger for
// stake reconciliation dynamic rather than hardcoded to 3 -- N is "however
// many db_questions rows apply to this group."
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('db_questions', function (Blueprint $table) {
            $table->uuid('group_id')->nullable()->after('id');
            $table->foreign('group_id')->references('id')->on('groups')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::table('db_questions', function (Blueprint $table) {
            $table->dropForeign(['group_id']);
            $table->dropColumn('group_id');
        });
    }
};
