<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('order_items') && ! Schema::hasColumn('order_items', 'selected_attributes')) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->json('selected_attributes')->nullable()->after('ac_spec');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('order_items') && Schema::hasColumn('order_items', 'selected_attributes')) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->dropColumn('selected_attributes');
            });
        }
    }
};
