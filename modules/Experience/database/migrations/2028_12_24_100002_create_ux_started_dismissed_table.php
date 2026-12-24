<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sprint 128.3: "Get started" checklists a person put away (per business, per person, per module). Central. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ux_started_dismissed', function (Blueprint $t): void {
            $t->string('tenant_id', 26);
            $t->string('who', 32); // the same one-way code as ux_task_events — never the person's id
            $t->string('module', 40);
            $t->timestamp('at')->nullable();
            $t->primary(['tenant_id', 'who', 'module']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ux_started_dismissed');
    }
};
