<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('providers', function (Blueprint $table) {
            $table->index('household_id');
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->index('household_id');
            $table->index('provider_id');
        });

        Schema::table('evidence', function (Blueprint $table) {
            $table->index('outage_id');
        });

        Schema::table('claim_items', function (Blueprint $table) {
            $table->index('claim_id');
            $table->index('outage_id');
        });
    }

    public function down(): void
    {
        if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        Schema::table('claim_items', function (Blueprint $table) {
            $table->dropIndex(['claim_id']);
            $table->dropIndex(['outage_id']);
        });

        Schema::table('evidence', function (Blueprint $table) {
            $table->dropIndex(['outage_id']);
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropIndex(['household_id']);
            $table->dropIndex(['provider_id']);
        });

        Schema::table('providers', function (Blueprint $table) {
            $table->dropIndex(['household_id']);
        });
    }
};
