<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 100);
            $table->string('phone', 15)->unique();
            $table->string('email', 150)->unique()->nullable();
            $table->string('city', 50)->nullable();
            $table->smallInteger('liquidity_tier')->default(1); // 1=<10L, 2=10-25L, 3=25-50L, 4=>50L
            $table->smallInteger('joint_preference')->default(2); // 1=amenable, 2=not known, 3=flexible
            $table->smallInteger('investment_interest')->default(3); // 1=growth, 2=recurring, 3=both
            $table->boolean('pan_verified')->default(false);
            $table->boolean('kyc_complete')->default(false);
            $table->string('otp', 10)->nullable();
            $table->timestamp('otp_expires_at')->nullable();
            $table->decimal('consensus_score', 5, 2)->default(0);
            $table->smallInteger('rounds_completed')->default(0);
            $table->boolean('is_admin')->default(false);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
