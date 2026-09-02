<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_links', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('group_id');
            $table->uuid('added_by'); // user id of member or admin who added
            $table->string('url', 1000); // full URL from Housing.com/99acres etc
            $table->string('portal_name', 50)->nullable(); // Housing.com/99acres/MagicBricks/SquareYards
            $table->string('property_title', 200)->nullable(); // title from portal
            $table->decimal('listed_price_inr', 12, 2)->nullable(); // price shown on portal
            $table->string('location', 200)->nullable(); // property location
            $table->boolean('is_selected')->default(false); // group selected this property
            $table->timestamp('selected_at')->nullable();
            $table->timestamps();

            $table->foreign('group_id')->references('id')->on('groups')->onDelete('cascade');
            $table->index(['group_id', 'is_selected']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_links');
    }
};
