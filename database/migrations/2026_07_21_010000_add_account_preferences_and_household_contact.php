<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('theme_preference', 16)->default('system')->after('password');
            $table->string('ui_density', 16)->default('comfortable')->after('theme_preference');
        });

        Schema::table('households', function (Blueprint $table) {
            $table->string('phone', 50)->nullable()->after('time_zone');
            $table->text('address')->nullable()->after('phone');
        });
    }

    public function down(): void
    {
        Schema::table('households', function (Blueprint $table) {
            $table->dropColumn(['phone', 'address']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['theme_preference', 'ui_density']);
        });
    }
};
