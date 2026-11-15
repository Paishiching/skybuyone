<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['cart_items', 'order_items'] as $tableName) {
            if (! Schema::hasTable($tableName) || Schema::hasColumn($tableName, 'ac_spec')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) {
                $table->json('ac_spec')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['cart_items', 'order_items'] as $tableName) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'ac_spec')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('ac_spec');
            });
        }
    }
};
