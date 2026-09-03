<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('option_value_map', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('option_id');
            $table->uuid('value_id');
            $table->timestamps();

            $table->foreign('option_id')->references('id')->on('options')->onDelete('cascade');
            $table->foreign('value_id')->references('id')->on('option_values')->onDelete('cascade');
            $table->unique(['option_id', 'value_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('option_value_map');
    }
};
