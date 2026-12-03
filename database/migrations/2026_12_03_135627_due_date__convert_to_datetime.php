<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('curriculum_subscriptions', function (Blueprint $table) {
            $table->dateTime('due_date')->nullable()->default(null)->change();
        });
        Schema::table('kanban_subscriptions', function (Blueprint $table) {
            $table->dateTime('due_date')->nullable()->default(null)->change();
        });
        Schema::table('map_marker_subscriptions', function (Blueprint $table) {
            $table->dateTime('due_date')->nullable()->default(null)->change();
        });
        Schema::table('map_subscriptions', function (Blueprint $table) {
            $table->dateTime('due_date')->nullable()->default(null)->change();
        });
        Schema::table('meeting_subscriptions', function (Blueprint $table) {
            $table->dateTime('due_date')->nullable()->default(null)->change();
        });
        Schema::table('meeting_subscriptions', function (Blueprint $table) {
            $table->dateTime('due_date')->nullable()->default(null)->change();
        });
        Schema::table('videoconference_subscriptions', function (Blueprint $table) {
            $table->dateTime('due_date')->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        Schema::table('curriculum_subscriptions', function (Blueprint $table) {
            $table->date('due_date')->nullable()->default(null)->change();
        });
        Schema::table('kanban_subscriptions', function (Blueprint $table) {
            $table->date('due_date')->nullable()->default(null)->change();
        });
        Schema::table('map_marker_subscriptions', function (Blueprint $table) {
            $table->date('due_date')->nullable()->default(null)->change();
        });
        Schema::table('map_subscriptions', function (Blueprint $table) {
            $table->date('due_date')->nullable()->default(null)->change();
        });
        Schema::table('meeting_subscriptions', function (Blueprint $table) {
            $table->date('due_date')->nullable()->default(null)->change();
        });
        Schema::table('meeting_subscriptions', function (Blueprint $table) {
            $table->date('due_date')->nullable()->default(null)->change();
        });
        Schema::table('videoconference_subscriptions', function (Blueprint $table) {
            $table->date('due_date')->nullable()->default(null)->change();
        });
    }
};
