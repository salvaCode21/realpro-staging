<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 22 Dec 2026 -- member dashboard additions (owner spec):
//
// saved_properties: the heart / "Save" on the property list and detail pages was visual only
// (no table behind it). One row per user per saved property; feeds the dashboard's
// "Saved properties" page.
//
// property_ledger_entries: the month-wise account / statement. No recurring income/expense
// record existed anywhere. Until real payment rails exist, admin enters each group's monthly
// figures for the WHOLE property (rent received, maintenance, tax, ...); a member's statement
// shows their own stake-% share of each entry, month by month, with a running balance.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_properties', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('user_id');
            $t->uuid('property_id');
            $t->timestamps();
            $t->unique(['user_id', 'property_id']);
            $t->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $t->foreign('property_id')->references('id')->on('properties')->cascadeOnDelete();
        });

        Schema::create('property_ledger_entries', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('group_id');
            $t->date('entry_month');                 // always the 1st of the month it belongs to
            $t->string('kind', 30);                  // rent | other_income | maintenance | tax | other_expense
            $t->decimal('amount_inr', 14, 2);        // whole-property amount, always positive
            $t->string('note', 300)->nullable();
            $t->uuid('created_by')->nullable();
            $t->timestamps();
            $t->index(['group_id', 'entry_month']);
            $t->foreign('group_id')->references('id')->on('groups')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_ledger_entries');
        Schema::dropIfExists('saved_properties');
    }
};
