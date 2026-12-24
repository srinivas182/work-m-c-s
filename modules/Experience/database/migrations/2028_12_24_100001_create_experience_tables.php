<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Sprint 127 — how easy WURK is to use, on the central database because HQ reads it across every business. Nothing
 * here names a person: "who" is a keyed hash, used only so nobody is asked the same thing twice.
 * - ux_task_events: a key task done (record a sale, send an invoice…), how long it took and, if they answered, how easy;
 * - ux_firsts: the first time a business did each task (time to first value);
 * - ux_signals: from real visits — page speed, taps, saves that failed, screens that crashed;
 * - ux_active_days: which parts of WURK a business used on a day (adoption, weekly active);
 * - ux_surveys: the 10-question SUS survey, once per person;
 * - ux_task_tests: timed task tests run by WURK's team, typed in by HQ.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ux_task_events', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('tenant_id')->index();
            $table->string('task', 40);
            $table->string('who', 32);
            $table->string('role', 30)->nullable();
            $table->unsignedInteger('seconds')->nullable();
            $table->unsignedTinyInteger('score')->nullable(); // 1 very hard … 5 very easy
            $table->string('comment', 300)->nullable();
            $table->dateTime('rated_at')->nullable();
            $table->dateTime('created_at');
            $table->index(['task', 'created_at']);
            $table->index(['who', 'task', 'rated_at']);
        });
        Schema::create('ux_firsts', function (Blueprint $table) {
            $table->ulid('tenant_id');
            $table->string('task', 40);
            $table->dateTime('at');
            $table->primary(['tenant_id', 'task']);
        });
        Schema::create('ux_signals', function (Blueprint $table) {
            $table->id();
            $table->ulid('tenant_id')->nullable()->index();
            $table->string('surface', 8); // business | hq | agent
            $table->string('kind', 12);   // load | nav | tap | save_ok | save_bad | crash | offline
            $table->string('page', 120);  // the page, with ids taken out
            $table->float('value')->nullable(); // milliseconds for load / nav / tap
            $table->string('device', 8);  // phone | desktop
            $table->dateTime('created_at')->index();
            $table->index(['kind', 'created_at']);
        });
        Schema::create('ux_active_days', function (Blueprint $table) {
            $table->ulid('tenant_id');
            $table->date('day');
            $table->string('module', 30);
            $table->primary(['tenant_id', 'day', 'module']);
            $table->index('day');
        });
        Schema::create('ux_surveys', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('tenant_id')->index();
            $table->string('who', 32);
            $table->string('role', 30)->nullable();
            $table->unsignedTinyInteger('score')->nullable(); // 0–100; null = said "not now"
            $table->json('answers')->nullable();
            $table->dateTime('created_at');
            $table->index(['who', 'created_at']);
        });
        Schema::create('ux_task_tests', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('role', 20);
            $table->string('task', 40);
            $table->unsignedInteger('seconds');
            $table->boolean('success');
            $table->boolean('helped')->default(false);
            $table->string('tester', 60)->nullable(); // a first name or "Tester 3" — whatever the team uses
            $table->string('note', 300)->nullable();
            $table->ulid('entered_by');
            $table->dateTime('created_at');
            $table->index(['role', 'task']);
        });
    }

    public function down(): void
    {
        foreach (['ux_task_tests', 'ux_surveys', 'ux_active_days', 'ux_signals', 'ux_firsts', 'ux_task_events'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
