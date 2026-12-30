<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('households', function (Blueprint $table) {
            $table->unique('user_id', 'households_user_id_unique');
            $table->dropIndex('households_user_id_index');
        });

        Schema::table('claim_items', function (Blueprint $table) {
            $table->unique(['claim_id', 'outage_id'], 'claim_items_claim_outage_unique');
        });

        Schema::table('evidence', function (Blueprint $table) {
            $table->unique('stored_name', 'evidence_stored_name_unique');
        });
    }

    public function down(): void
    {
        Schema::table('evidence', function (Blueprint $table) {
            $table->dropUnique('evidence_stored_name_unique');
        });

        Schema::table('claim_items', function (Blueprint $table) {
            $table->dropUnique('claim_items_claim_outage_unique');
        });

        Schema::table('households', function (Blueprint $table) {
            $table->index('user_id', 'households_user_id_index');
            $table->dropUnique('households_user_id_unique');
        });
    }
};
