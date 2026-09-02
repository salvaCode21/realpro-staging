<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('groups', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 100);
            $table->string('property_city', 50)->nullable();
            $table->string('property_type', 30)->nullable(); // residential/commercial/mixed
            $table->decimal('property_cost', 12, 2)->nullable(); // current agreed cost in INR
            $table->enum('status', [
                'forming',
                'active',
                'voting',
                'polis_shown',
                'doodle_shown',
                'window_open',
                'goal_fired',
                'batna',
                'maq',
                'purchase_vote',
                'seller_discussion',
                'agreement',
                'complete'
            ])->default('forming');
            $table->decimal('total_stake_allocated', 5, 2)->default(0); // sum of member stakes %
            $table->boolean('creation_permitted')->default(false); // admin must permit
            $table->timestamp('permitted_at')->nullable();
            $table->uuid('permitted_by')->nullable(); // admin user id
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('groups');
    }
};
