<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('households', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('time_zone');
            $table->timestamps();
        });

        Schema::create('providers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('country_code', 2);
            $table->string('website')->nullable();
            $table->json('contacts')->nullable();
            $table->json('office')->nullable();
            $table->json('complaint_channels')->nullable();
            $table->string('ticket_pattern')->nullable();
            $table->unsignedInteger('response_target_minutes')->nullable();
            $table->unsignedInteger('restoration_target_minutes')->nullable();
            $table->text('claim_instructions')->nullable();
            $table->json('required_evidence')->nullable();
            $table->json('policy');
            $table->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained()->cascadeOnDelete();
            $table->foreignId('provider_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('account_reference');
            $table->unsignedBigInteger('monthly_price_minor');
            $table->string('currency', 3);
            $table->string('billing_cycle');
            $table->unsignedTinyInteger('billing_anchor_day');
            $table->string('time_zone');
            $table->boolean('active')->default(true);
            $table->string('monitor_url')->nullable();
            $table->boolean('monitor_enabled')->default(false);
            $table->timestamps();
        });

        Schema::create('outages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('restored_at')->nullable();
            $table->string('status');
            $table->string('source');
            $table->string('classification')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['subscription_id', 'started_at']);
        });

        Schema::create('contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outage_id')->constrained()->cascadeOnDelete();
            $table->timestamp('occurred_at');
            $table->string('channel');
            $table->boolean('contacted');
            $table->string('ticket_reference')->nullable();
            $table->text('summary')->nullable();
            $table->timestamps();
            $table->index(['outage_id', 'occurred_at']);
        });

        Schema::create('evidence', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outage_id')->constrained()->cascadeOnDelete();
            $table->string('original_name');
            $table->string('stored_name');
            $table->string('mime_type');
            $table->unsignedBigInteger('size_bytes');
            $table->timestamp('captured_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->timestamp('period_start');
            $table->timestamp('period_end');
            $table->string('status');
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->string('provider_reference')->nullable();
            $table->unsignedBigInteger('requested_minor')->nullable();
            $table->unsignedBigInteger('approved_minor')->nullable();
            $table->unsignedBigInteger('applied_minor')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['subscription_id', 'period_start', 'period_end']);
        });

        Schema::create('claim_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('claim_id')->constrained()->cascadeOnDelete();
            $table->foreignId('outage_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('eligible_minutes');
            $table->unsignedBigInteger('requested_minor');
            $table->unsignedInteger('approved_minutes')->nullable();
            $table->unsignedBigInteger('approved_minor')->nullable();
            $table->timestamps();
        });

        Schema::create('monitor_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->timestamp('checked_at');
            $table->boolean('ok');
            $table->unsignedSmallInteger('status_code')->nullable();
            $table->unsignedInteger('latency_ms')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();
            $table->index(['subscription_id', 'checked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitor_checks');
        Schema::dropIfExists('claim_items');
        Schema::dropIfExists('claims');
        Schema::dropIfExists('evidence');
        Schema::dropIfExists('contacts');
        Schema::dropIfExists('outages');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('providers');
        Schema::dropIfExists('households');
    }
};
