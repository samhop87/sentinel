<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('project_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('key')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });

        Schema::create('issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('fingerprint', 64);
            $table->string('title');
            $table->string('exception_class')->nullable();
            $table->string('culprit')->nullable();
            $table->string('level', 30)->default('error');
            $table->string('status', 20)->default('open');
            $table->unsignedBigInteger('events_count')->default(0);
            $table->timestamp('first_seen_at');
            $table->timestamp('last_seen_at');
            $table->timestamps();

            $table->unique(['project_id', 'fingerprint']);
            $table->index(['project_id', 'status', 'last_seen_at']);
        });

        Schema::create('issue_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('issue_id')->constrained()->cascadeOnDelete();
            $table->timestamp('occurred_at');
            $table->string('environment')->nullable();
            $table->string('level', 30)->default('error');
            $table->text('message');
            $table->string('exception_class')->nullable();
            $table->json('stacktrace')->nullable();
            $table->json('request_context')->nullable();
            $table->json('tags')->nullable();
            $table->json('context')->nullable();
            $table->string('route')->nullable();
            $table->string('method', 20)->nullable();
            $table->text('url')->nullable();
            $table->string('ip_address', 64)->nullable();
            $table->string('user_identifier')->nullable();
            $table->timestamps();

            $table->index(['issue_id', 'occurred_at']);
        });

        Schema::create('issue_hourly_counts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('issue_id')->constrained()->cascadeOnDelete();
            $table->timestamp('bucket_start');
            $table->unsignedInteger('count')->default(0);

            $table->unique(['issue_id', 'bucket_start']);
        });

        Schema::create('webhook_endpoints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('provider', 20);
            $table->text('webhook_url');
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_tested_at')->nullable();
            $table->timestamps();
        });

        Schema::create('alert_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type', 40);
            $table->unsignedInteger('threshold')->nullable();
            $table->unsignedInteger('window_hours')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('alert_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alert_rule_id')->constrained('alert_rules')->cascadeOnDelete();
            $table->foreignId('webhook_endpoint_id')->constrained('webhook_endpoints')->cascadeOnDelete();
            $table->foreignId('issue_id')->constrained()->cascadeOnDelete();
            $table->timestamp('bucket_start')->nullable();
            $table->string('dedupe_key')->unique();
            $table->string('status', 20)->default('queued');
            $table->unsignedInteger('response_code')->nullable();
            $table->text('response_body')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alert_deliveries');
        Schema::dropIfExists('alert_rules');
        Schema::dropIfExists('webhook_endpoints');
        Schema::dropIfExists('issue_hourly_counts');
        Schema::dropIfExists('issue_events');
        Schema::dropIfExists('issues');
        Schema::dropIfExists('project_keys');
        Schema::dropIfExists('projects');
    }
};
